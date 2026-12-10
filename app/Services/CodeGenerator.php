<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Sequential codes such as LOT-2026-000001.
 *
 * Must run inside an open DB::transaction(). The counter row stays locked
 * until that transaction commits, so the following insert cannot race.
 *
 * Do not take FOR UPDATE on the business table. A range lock there is shared
 * by every concurrent insert, and the inserts then deadlock (MySQL 1213).
 */
class CodeGenerator
{
    public static function next(string $table, string $column, string $prefix, int $pad = 6): string
    {
        $year = date('Y');
        $sequenceKey = "{$table}.{$column}.{$prefix}.{$year}";
        $now = now()->toDateTimeString();

        // Exclusive lock on one counter row. INSERT IGNORE only takes a shared
        // lock, and two shared locks plus a later update deadlock the same way.
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'INSERT INTO code_sequences (sequence_key, current_value, created_at, updated_at) VALUES (?, 0, ?, ?) ON DUPLICATE KEY UPDATE current_value = current_value',
                [$sequenceKey, $now, $now]
            );
        } else {
            DB::table('code_sequences')->insertOrIgnore([
                'sequence_key' => $sequenceKey,
                'current_value' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $current = DB::table('code_sequences')
            ->where('sequence_key', $sequenceKey)
            ->lockForUpdate()
            ->value('current_value');

        if ($current === null) {
            throw new RuntimeException('Could not allocate the next number. Please try again.');
        }

        $seq = ((int) $current) + 1;

        // First number of this year: continue after codes already stored.
        if ((int) $current === 0) {
            $latest = DB::table($table)
                ->where($column, 'like', "{$prefix}-{$year}-%")
                ->orderByDesc($column)
                ->value($column);

            if (is_string($latest) && preg_match('/(\d+)$/', $latest, $m)) {
                $seq = ((int) $m[1]) + 1;
            }
        }

        DB::table('code_sequences')->where('sequence_key', $sequenceKey)->update([
            'current_value' => $seq,
            'updated_at' => $now,
        ]);

        return sprintf('%s-%s-%s', $prefix, $year, str_pad((string) $seq, $pad, '0', STR_PAD_LEFT));
    }

    /**
     * Sequential codes such as KENG-01. Must run inside an open DB::transaction().
     */
    public static function nextPlain(string $table, string $column, string $prefix, int $pad = 2): string
    {
        $sequenceKey = "{$table}.{$column}.{$prefix}";
        $now = now()->toDateTimeString();

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'INSERT INTO code_sequences (sequence_key, current_value, created_at, updated_at) VALUES (?, 0, ?, ?) ON DUPLICATE KEY UPDATE current_value = current_value',
                [$sequenceKey, $now, $now]
            );
        } else {
            DB::table('code_sequences')->insertOrIgnore([
                'sequence_key' => $sequenceKey,
                'current_value' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $current = DB::table('code_sequences')
            ->where('sequence_key', $sequenceKey)
            ->lockForUpdate()
            ->value('current_value');

        if ($current === null) {
            throw new RuntimeException('Could not allocate the next number. Please try again.');
        }

        $seq = ((int) $current) + 1;

        if ((int) $current === 0) {
            $highest = self::highestSuffix($table, $column, $prefix);
            if ($highest > 0) {
                $seq = $highest + 1;
            }
        }

        DB::table('code_sequences')->where('sequence_key', $sequenceKey)->update([
            'current_value' => $seq,
            'updated_at' => $now,
        ]);

        return self::formatPlain($prefix, $seq, $pad);
    }

    /**
     * Next plain code for display. Does not reserve the number.
     */
    public static function previewPlain(string $table, string $column, string $prefix, int $pad = 2): string
    {
        $sequenceKey = "{$table}.{$column}.{$prefix}";
        $stored = (int) DB::table('code_sequences')->where('sequence_key', $sequenceKey)->value('current_value');
        $seq = max($stored, self::highestSuffix($table, $column, $prefix)) + 1;

        return self::formatPlain($prefix, $seq, $pad);
    }

    private static function formatPlain(string $prefix, int $seq, int $pad): string
    {
        return sprintf('%s-%s', $prefix, str_pad((string) $seq, $pad, '0', STR_PAD_LEFT));
    }

    private static function highestSuffix(string $table, string $column, string $prefix): int
    {
        $highest = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';

        foreach (DB::table($table)->where($column, 'like', $prefix . '-%')->pluck($column) as $value) {
            if (is_string($value) && preg_match($pattern, $value, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $highest;
    }
}

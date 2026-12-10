<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Earlier records were written with the application clock set to UTC while
 * MySQL read those clock values as local time. Add 5 hours 30 minutes so the
 * stored clock matches India Standard Time.
 */
return new class extends Migration
{
    public function up(): void
    {
        $skip = [
            'migrations', 'sessions', 'cache', 'cache_locks',
            'jobs', 'job_batches', 'failed_jobs', 'sqlite_sequence',
        ];

        $eventColumns = [
            'motors' => ['received_date', 'ready_notified_at'],
            'motor_movements' => ['moved_at'],
            'job_cards' => ['final_inspection_date', 'closed_at'],
            'material_lots' => ['inward_date'],
            'stock_transactions' => ['transaction_date', 'cancelled_at'],
            'dispatches' => ['dispatched_at'],
            'test_records' => ['tested_at'],
            'stock_reconciliations' => ['approved_at'],
            'motor_change_histories' => ['changed_at'],
            'alerts' => ['read_at', 'emailed_at'],
            'jwt_tokens' => ['expires_at', 'revoked_at'],
            'personal_access_tokens' => ['last_used_at', 'expires_at'],
        ];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (in_array($table, $skip, true) || str_starts_with($table, 'sqlite_')) {
                continue;
            }

            $columns = [];
            foreach (['created_at', 'updated_at'] as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $columns[] = $column;
                }
            }
            foreach ($eventColumns[$table] ?? [] as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $columns[] = $column;
                }
            }

            $this->shift($table, array_values(array_unique($columns)));
        }
    }

    public function down(): void
    {
        // The previous clock values cannot be separated from times saved after this change.
    }

    private function shift(string $table, array $columns): void
    {
        if ($columns === []) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        $assignments = [];
        foreach ($columns as $column) {
            $assignments[] = $driver === 'sqlite'
                ? "\"{$column}\" = datetime(\"{$column}\", '+330 minutes')"
                : "`{$column}` = DATE_ADD(`{$column}`, INTERVAL 330 MINUTE)";
        }

        $wrapped = $driver === 'sqlite' ? "\"{$table}\"" : "`{$table}`";
        DB::statement('UPDATE '.$wrapped.' SET '.implode(', ', $assignments));
    }
};

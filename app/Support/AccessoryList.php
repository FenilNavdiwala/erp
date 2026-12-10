<?php

namespace App\Support;

class AccessoryList
{
    public static function fromRequest(?array $rows): array
    {
        $clean = [];
        foreach ($rows ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $clean[] = [
                'item_code' => trim((string) ($row['item_code'] ?? '')),
                'name' => $name,
                'quantity' => trim((string) ($row['quantity'] ?? '1')) ?: '1',
                'returned' => filter_var($row['returned'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $clean;
    }
}

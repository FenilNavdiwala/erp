<?php

namespace App\Services;

use App\Models\Motor;
use App\Models\MotorChangeHistory;
use Illuminate\Support\Facades\Auth;

class MotorChangeHistoryService
{
    public static function record(Motor $motor, array $before, array $after, bool $initial = false): void
    {
        $rows = [];

        foreach (self::scalarFields() as $key => $meta) {
            $previous = self::normalize($before[$key] ?? null);
            $updated = self::normalize($after[$key] ?? null);
            if ($previous === $updated) {
                continue;
            }
            if ($initial && $updated === '') {
                continue;
            }

            $rows[] = [
                'section' => $meta['section'],
                'field_name' => $meta['label'],
                'previous_value' => $previous === '' ? null : $previous,
                'updated_value' => $updated === '' ? null : $updated,
            ];
        }

        $beforeRows = self::accessoryRows($before['accessories'] ?? []);
        $afterRows = self::accessoryRows($after['accessories'] ?? []);
        $labels = [
            'item_code' => 'Item code',
            'name' => 'Item',
            'quantity' => 'Qty',
            'returned' => 'Returned',
        ];
        $count = max(count($beforeRows), count($afterRows));

        for ($index = 0; $index < $count; $index++) {
            foreach ($labels as $key => $label) {
                $previous = $beforeRows[$index][$key] ?? '';
                $updated = $afterRows[$index][$key] ?? '';
                if ($key === 'returned') {
                    $previous = $previous === '' ? 'No' : $previous;
                    $updated = $updated === '' ? 'No' : $updated;
                }
                if ($previous === $updated) {
                    continue;
                }
                if ($initial && ($updated === '' || ($key === 'returned' && $updated === 'No'))) {
                    continue;
                }

                $rows[] = [
                    'section' => 'accessories',
                    'field_name' => 'Accessory '.($index + 1).' · '.$label,
                    'previous_value' => $previous === '' ? null : $previous,
                    'updated_value' => $updated === '' ? null : $updated,
                ];
            }
        }

        if ($rows === []) {
            return;
        }

        $changedAt = now();
        $userId = Auth::id();

        foreach ($rows as $row) {
            MotorChangeHistory::create($row + [
                'motor_id' => $motor->id,
                'changed_by' => $userId,
                'changed_at' => $changedAt,
            ]);
        }
    }

    private static function scalarFields(): array
    {
        return [
            'vendor_number' => ['section' => 'customer', 'label' => 'Vendor Number'],
            'gate_pass_number' => ['section' => 'customer', 'label' => 'Gate Pass Number'],
            'plant_area' => ['section' => 'customer', 'label' => 'Plant / Area'],
            'vendor_code' => ['section' => 'customer', 'label' => 'Vendor Code'],
            'work_order_number' => ['section' => 'customer', 'label' => 'Work Order Number'],
            'work_order_date' => ['section' => 'customer', 'label' => 'Work Order Date'],
            'gate_pass_date' => ['section' => 'customer', 'label' => 'Gate Pass Date'],
            'extra_details' => ['section' => 'customer', 'label' => 'Extra Details'],
            'motor_serial_no' => ['section' => 'nameplate', 'label' => 'Motor Sr. No.'],
            'party_item_code' => ['section' => 'nameplate', 'label' => 'Party Item Code'],
            'bearing_number' => ['section' => 'nameplate', 'label' => 'Bearing Number (DE)'],
            'bearing_number_nde' => ['section' => 'nameplate', 'label' => 'Bearing Number (NDE)'],
            'bearing_type' => ['section' => 'nameplate', 'label' => 'Bearing Type'],
            'technical_specifications' => ['section' => 'nameplate', 'label' => 'Technical Specifications'],
            'insulation_class' => ['section' => 'nameplate', 'label' => 'Insulation Class'],
            'make' => ['section' => 'nameplate', 'label' => 'Make / Manufacturer'],
            'model' => ['section' => 'nameplate', 'label' => 'Model / Type'],
            'job_type' => ['section' => 'nameplate', 'label' => 'Job Type'],
            'complaint' => ['section' => 'nameplate', 'label' => 'Reported Complaint'],
            'rating_hp' => ['section' => 'nameplate', 'label' => 'Rating (HP)'],
            'rating_kw' => ['section' => 'nameplate', 'label' => 'Rating (kW)'],
            'rpm' => ['section' => 'nameplate', 'label' => 'Speed (RPM)'],
            'voltage' => ['section' => 'nameplate', 'label' => 'Voltage'],
            'current_rating' => ['section' => 'nameplate', 'label' => 'Full Load Current'],
            'frame_size' => ['section' => 'nameplate', 'label' => 'Frame size'],
            'phase' => ['section' => 'nameplate', 'label' => 'Phase'],
            'poles' => ['section' => 'nameplate', 'label' => 'Poles'],
            'frequency' => ['section' => 'nameplate', 'label' => 'Frequency'],
            'mounting' => ['section' => 'nameplate', 'label' => 'Mounting'],
            'promised_date' => ['section' => 'nameplate', 'label' => 'Promised date'],
        ];
    }

    private static function accessoryRows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $clean = [];
        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $clean[] = [
                'item_code' => trim((string) ($row['item_code'] ?? '')),
                'name' => trim((string) ($row['name'] ?? '')),
                'quantity' => trim((string) ($row['quantity'] ?? '')),
                'returned' => filter_var($row['returned'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No',
            ];
        }

        return $clean;
    }

    private static function normalize(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value === null) {
            return '';
        }

        $string = trim((string) $value);
        if ($string !== '' && is_numeric($string)) {
            $string = rtrim(rtrim(number_format((float) $string, 4, '.', ''), '0'), '.');
        }

        return $string;
    }
}

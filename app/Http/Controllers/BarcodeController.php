<?php

namespace App\Http\Controllers;

use App\Models\MaterialLot;
use App\Models\Motor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    /**
     * Universal Barcode & Damaged Tag Lookup
     * Matches against Motor Barcode, Motor ID, Customer Serial Number, Material Lot Barcode, or Lot Number.
     */
    public function lookup(string $code): JsonResponse
    {
        $code = trim($code);

        // 1. Check Motor
        $motor = Motor::with(['customer', 'location', 'jobCard'])
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('motor_id', $code)
                    ->orWhere('customer_serial_no', $code);
            })
            ->first();

        if ($motor) {
            return response()->json([
                'found' => true,
                'type' => 'motor',
                'title' => "Motor {$motor->motor_id}",
                'subtitle' => "{$motor->make} {$motor->model} • Customer: {$motor->customer?->name}",
                'status' => $motor->status,
                'location' => $motor->location?->name ?? 'Unassigned',
                'barcode' => $motor->barcode,
                'data' => $motor,
                'links' => [
                    'view' => url("/motors/{$motor->id}"),
                    'job_card' => $motor->jobCard ? url("/job-cards/{$motor->jobCard->id}") : null,
                    'movement' => url("/motors/movement?barcode={$motor->barcode}"),
                    'testing' => url("/testing?barcode={$motor->barcode}"),
                    'issue_material' => url("/materials/issue?motor_id={$motor->id}"),
                ],
            ]);
        }

        // 2. Check Material Lot
        $lot = MaterialLot::with(['material.category', 'material.subcategory', 'supplier', 'location'])
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)->orWhere('lot_number', $code);
            })
            ->first();

        if ($lot) {
            return response()->json([
                'found' => true,
                'type' => 'material_lot',
                'title' => "Material Lot {$lot->lot_number}",
                'subtitle' => "{$lot->material?->name} ({$lot->material?->categoryLabel()})",
                'status' => $lot->is_active ? 'ACTIVE' : 'INACTIVE',
                'location' => $lot->location?->name ?? 'Store',
                'current_stock' => $lot->current_weight . ' ' . $lot->material?->unit,
                'barcode' => $lot->barcode,
                'data' => $lot,
                'links' => [
                    'issue' => url("/materials/issue?lot_id={$lot->id}"),
                    'adjust' => url("/stock-adjustments?lot_id={$lot->id}"),
                ],
            ]);
        }

        return response()->json([
            'found' => false,
            'message' => "No Motor or Material Lot found matching '{$code}'. Please check the tag or search by Customer Serial No / Motor ID.",
        ], 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Motor;
use App\Models\MotorMovement;
use App\Services\AlertService;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinishedStockController extends Controller
{
    public function index(): View
    {
        $finishedMotors = Motor::whereIn('status', ['FINISHED', 'READY_FOR_DISPATCH'])
            ->with(['customer', 'location', 'testRecords' => function ($q) {
                $q->orderByDesc('id');
            }])
            ->orderByDesc('id')
            ->paginate(25);

        $locations = Location::where('is_active', true)->get();

        return view('finished_stock.index', compact('finishedMotors', 'locations'));
    }

    public function markReady(Request $request, Motor $motor): JsonResponse|RedirectResponse
    {
        $oldStatus = $motor->status;
        $motor->status = 'READY_FOR_DISPATCH';
        if ($request->filled('location_id')) {
            $motor->location_id = $request->location_id;
        }
        $motor->save();

        MotorMovement::create([
            'motor_id' => $motor->id,
            'from_status' => $oldStatus,
            'to_status' => 'READY_FOR_DISPATCH',
            'from_location_id' => $motor->location_id,
            'to_location_id' => $motor->location_id,
            'remarks' => 'Scanned into finished store, marked ready for dispatch',
            'moved_by' => Auth::id(),
            'moved_at' => now(),
        ]);

        AuditService::log(
            action: 'ready_for_dispatch',
            module: 'finished_stock',
            recordType: Motor::class,
            recordId: $motor->id,
            newValues: ['status' => 'READY_FOR_DISPATCH']
        );

        app(AlertService::class)->motorReady($motor->fresh('customer'));

        if ($request->wantsJson()) {
            return response()->json(['message' => "Motor {$motor->motor_id} marked READY FOR DISPATCH."]);
        }

        return redirect()->route('finished-stock.index')
            ->with('success', "Motor {$motor->motor_id} marked Ready for Dispatch.");
    }
}

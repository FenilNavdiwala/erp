<?php

namespace App\Http\Controllers;

use App\Models\Dispatch;
use App\Models\JobCard;
use App\Models\Motor;
use App\Models\MotorMovement;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function index(): View
    {
        $readyMotors = Motor::whereIn('status', ['READY_FOR_DISPATCH', 'FINISHED'])
            ->with(['customer', 'location', 'jobCard'])
            ->orderByDesc('id')
            ->get();

        $recentDispatches = Dispatch::with(['motor', 'customer', 'dispatcher'])
            ->orderByDesc('id')
            ->paginate(25);

        return view('dispatch.index', compact('readyMotors', 'recentDispatches'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'motor_id' => ['required', 'exists:motors,id'],
            'challan_number' => ['nullable', 'string', 'max:50'],
            'transporter' => ['nullable', 'string', 'max:255'],
            'vehicle_number' => ['nullable', 'string', 'max:30'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $motor = Motor::findOrFail($data['motor_id']);
            $jobCard = JobCard::where('motor_id', $motor->id)->first();

            // Validation: Must be READY_FOR_DISPATCH or FINISHED
            if (!in_array($motor->status, ['READY_FOR_DISPATCH', 'FINISHED'])) {
                $err = "Dispatch blocked: Motor {$motor->motor_id} is in '{$motor->status}' status. Only motors in 'READY_FOR_DISPATCH' or 'FINISHED' status can be dispatched.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            // Strict Validation: Must have at least one passed quality test
            if (!$motor->hasPassedTest()) {
                $err = "Dispatch blocked: Motor {$motor->motor_id} has not passed final quality testing. A PASS test record is mandatory before dispatch.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            // Strict Validation: Supervisor final inspection (approved) required
            if (!$jobCard || $jobCard->status === 'cancelled') {
                $err = "Dispatch blocked: Job Card is missing or cancelled for Motor {$motor->motor_id}.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            if (!$jobCard->hasFinalInspection() || $jobCard->status !== 'completed') {
                $err = "Dispatch blocked: Motor {$motor->motor_id} requires supervisor Final Inspection (Approved) on Job Card {$jobCard->job_id} before dispatch.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            $dispId = \App\Services\CodeGenerator::next('dispatches', 'dispatch_id', 'DIS');

            $dispatch = Dispatch::create([
                'dispatch_id' => $dispId,
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard?->id,
                'customer_id' => $motor->customer_id,
                'challan_number' => $data['challan_number'] ?? null,
                'transporter' => $data['transporter'] ?? null,
                'vehicle_number' => $data['vehicle_number'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'dispatched_by' => Auth::id(),
                'dispatched_at' => now(),
            ]);

            // Mark Motor DISPATCHED
            $oldStatus = $motor->status;
            $motor->status = 'DISPATCHED';
            $motor->save();

            // Close Job Card
            if ($jobCard) {
                $jobCard->status = 'closed';
                $jobCard->closed_at = now();
                $jobCard->save();
            }

            MotorMovement::create([
                'motor_id' => $motor->id,
                'from_status' => $oldStatus,
                'to_status' => 'DISPATCHED',
                'from_location_id' => $motor->location_id,
                'to_location_id' => null,
                'remarks' => "Dispatched to customer. Challan: {$data['challan_number']}",
                'moved_by' => Auth::id(),
                'moved_at' => now(),
            ]);

            AuditService::log(
                action: 'motor_dispatch',
                module: 'dispatch',
                recordType: Dispatch::class,
                recordId: $dispatch->id,
                newValues: $dispatch->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Motor {$motor->motor_id} dispatched successfully. Challan: {$dispId}",
                    'dispatch' => $dispatch,
                ], 201);
            }

            return redirect()->route('dispatch.index')
                ->with('success', "Motor {$motor->motor_id} successfully dispatched under Challan {$dispId}.");
        });
    }

    public function print(Dispatch $dispatch): View
    {
        $dispatch->load(['motor.customer', 'motor.jobCard', 'customer', 'dispatcher', 'jobCard']);

        return view('prints.challan', compact('dispatch'));
    }
}

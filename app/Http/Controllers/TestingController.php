<?php

namespace App\Http\Controllers;

use App\Models\JobCard;
use App\Models\Motor;
use App\Models\MotorMovement;
use App\Models\TestRecord;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TestingController extends Controller
{
    public function index(Request $request): View
    {
        $query = Motor::whereNotIn('status', ['DISPATCHED'])
            ->with(['customer', 'jobCard', 'location']);

        if (!$request->filled('motor_id') && !$request->filled('barcode')) {
            $query->whereIn('status', ['TESTING', 'REWORK', 'VARNISHING_VPI', 'BALANCING']);
        }

        $pendingMotors = $query->orderByDesc('id')->get();

        if ($request->filled('motor_id')) {
            $specific = Motor::with(['customer', 'jobCard', 'location'])->find($request->motor_id);
            if ($specific && !$pendingMotors->contains('id', $specific->id)) {
                $pendingMotors->prepend($specific);
            }
        } elseif ($request->filled('barcode')) {
            $specific = Motor::with(['customer', 'jobCard', 'location'])
                ->where(function ($q) use ($request) {
                    $q->where('barcode', $request->barcode)
                        ->orWhere('motor_id', $request->barcode);
                })
                ->first();
            if ($specific && !$pendingMotors->contains('id', $specific->id)) {
                $pendingMotors->prepend($specific);
            }
        }

        $recentTests = TestRecord::with(['motor.customer', 'tester'])
            ->orderByDesc('id')
            ->paginate(25);

        $testConfigs = \App\Models\TestConfig::where('is_active', true)->get()->groupBy('job_type');

        return view('testing.index', compact('pendingMotors', 'recentTests', 'testConfigs'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'motor_id' => ['required', 'exists:motors,id'],
            'insulation_resistance' => ['nullable', 'string', 'max:50'],
            'winding_resistance' => ['nullable', 'string', 'max:50'],
            'no_load_current' => ['nullable', 'string', 'max:50'],
            'voltage' => ['nullable', 'string', 'max:50'],
            'current_phase_balance' => ['nullable', 'string', 'max:50'],
            'rpm' => ['nullable', 'string', 'max:50'],
            'vibration' => ['nullable', 'string', 'max:50'],
            'temperature' => ['nullable', 'string', 'max:50'],
            'high_voltage_test' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
            'result' => ['required', 'in:pass,fail,rework'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $motor = Motor::findOrFail($data['motor_id']);
            $jobCard = JobCard::where('motor_id', $motor->id)->first();

            // Motor must be in a testable status
            if (!in_array($motor->status, ['TESTING', 'REWORK'], true)) {
                $err = "Testing blocked: Motor {$motor->motor_id} is in '{$motor->status}'. Move it to TESTING (or REWORK) before entering results.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 409);
                }
                return back()->with('error', $err)->withInput();
            }

            // Enforce configurable mandatory tests by job type
            $mandatoryConfigs = \App\Models\TestConfig::where('job_type', $motor->job_type)
                ->where('is_mandatory', true)
                ->where('is_active', true)
                ->get();

            foreach ($mandatoryConfigs as $cfg) {
                if (empty($data[$cfg->field_name])) {
                    $err = "Mandatory test reading missing: '{$cfg->label}' is required for job type '{$motor->job_type}'.";
                    if ($request->wantsJson()) {
                        return response()->json(['message' => $err], 422);
                    }
                    return back()->with('error', $err)->withInput();
                }
            }

            $record = TestRecord::create([
                'job_card_id' => $jobCard?->id,
                'motor_id' => $motor->id,
                'insulation_resistance' => $data['insulation_resistance'] ?? null,
                'winding_resistance' => $data['winding_resistance'] ?? null,
                'no_load_current' => $data['no_load_current'] ?? null,
                'voltage' => $data['voltage'] ?? null,
                'current_phase_balance' => $data['current_phase_balance'] ?? null,
                'rpm' => $data['rpm'] ?? null,
                'vibration' => $data['vibration'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'high_voltage_test' => $data['high_voltage_test'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'result' => $data['result'],
                'tested_by' => Auth::id(),
                'tested_at' => now(),
            ]);

            // Auto-update Motor Status based on result: Pass -> FINISHED, Fail/Rework -> REWORK
            $oldStatus = $motor->status;
            $newStatus = ($data['result'] === 'pass') ? 'FINISHED' : 'REWORK';

            $motor->status = $newStatus;
            $motor->save();

            if ($jobCard) {
                \App\Services\RepairWorkDetailsConfig::syncProcessActivities($jobCard);
            }

            MotorMovement::create([
                'motor_id' => $motor->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'from_location_id' => $motor->location_id,
                'to_location_id' => $motor->location_id,
                'remarks' => "Quality testing result: {$data['result']}",
                'moved_by' => Auth::id(),
                'moved_at' => now(),
            ]);

            AuditService::log(
                action: 'quality_test',
                module: 'testing',
                recordType: TestRecord::class,
                recordId: $record->id,
                newValues: $record->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Test recorded. Motor {$motor->motor_id} is now {$newStatus}.",
                    'test' => $record,
                ], 201);
            }

            return redirect()->route('testing.index')
                ->with('success', "Test result [{$data['result']}] logged for Motor {$motor->motor_id}. Motor status updated to {$newStatus}.");
        });
    }

    public function certificate(Motor $motor): View
    {
        $record = $motor->testRecords()->with('tester')->orderByDesc('id')->first();
        if (!$record) {
            abort(404, 'No test record exists for this motor.');
        }
        $motor->load('customer', 'jobCard');

        return view('prints.certificate', compact('motor', 'record'));
    }
}

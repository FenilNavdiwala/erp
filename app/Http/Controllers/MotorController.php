<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\JobType;
use App\Models\Location;
use App\Models\Motor;
use App\Models\MotorMovement;
use App\Models\Reason;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use App\Services\MotorChangeHistoryService;
use App\Support\AccessoryList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MotorController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Motor::with(['customer', 'location', 'jobCard', 'jobType'])->orderByDesc('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('motor_id', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhere('customer_serial_no', 'like', "%{$s}%")
                    ->orWhere('make', 'like', "%{$s}%")
                    ->orWhereHas('customer', function ($cq) use ($s) {
                        $cq->where('name', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $motors = $query->paginate(25);
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        if ($request->wantsJson()) {
            return response()->json($motors);
        }

        return view('motors.index', compact('motors', 'customers', 'locations'));
    }

    public function inward(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $jobTypes = JobType::where('is_active', true)->orderBy('name')->get();
        $nextCustomerSerial = CodeGenerator::previewPlain('motors', 'customer_serial_no', 'KENG', 2);

        return view('motors.inward', compact('customers', 'locations', 'jobTypes', 'nextCustomerSerial'));
    }

    public function storeInward(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->input('barcode_mode') === 'auto') {
            $request->merge(['existing_barcode' => null]);
        } elseif ($request->has('existing_barcode')) {
            $trimmedBarcode = trim((string) $request->input('existing_barcode'));
            $request->merge(['existing_barcode' => $trimmedBarcode !== '' ? $trimmedBarcode : null]);
        }

        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'customer_serial_no' => ['nullable', 'string', 'max:100'],
            'vendor_number' => ['nullable', 'string', 'max:50'],
            'gate_pass_number' => ['nullable', 'string', 'max:50'],
            'plant_area' => ['nullable', 'string', 'max:100'],
            'vendor_code' => ['nullable', 'string', 'max:50'],
            'work_order_number' => ['nullable', 'string', 'max:50'],
            'work_order_date' => ['nullable', 'date'],
            'gate_pass_date' => ['nullable', 'date'],
            'extra_details' => ['nullable', 'string', 'max:2000'],
            'motor_serial_no' => ['nullable', 'string', 'max:100'],
            'party_item_code' => ['nullable', 'string', 'max:100'],
            'bearing_number' => ['nullable', 'string', 'max:100'],
            'bearing_number_nde' => ['nullable', 'string', 'max:100'],
            'bearing_type' => ['nullable', 'string', 'max:100'],
            'technical_specifications' => ['nullable', 'string', 'max:2000'],
            'insulation_class' => ['nullable', 'string', 'max:20'],
            'barcode_mode' => ['nullable', 'in:reuse,auto'],
            'existing_barcode' => ['required_if:barcode_mode,reuse', 'nullable', 'string', 'max:100', 'unique:motors,barcode'],
            'make' => ['required', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'rating_kw' => ['nullable', 'numeric', 'min:0'],
            'rating_hp' => ['nullable', 'numeric', 'min:0'],
            'rpm' => ['nullable', 'integer', 'min:0'],
            'voltage' => ['nullable', 'string', 'max:20'],
            'current_rating' => ['nullable', 'string', 'max:20'],
            'frame_size' => ['nullable', 'string', 'max:30'],
            'phase' => ['nullable', 'in:1,3'],
            'poles' => ['nullable', 'integer', 'min:2', 'max:24'],
            'frequency' => ['nullable', 'string', 'max:20'],
            'mounting' => ['nullable', 'string', 'max:30'],
            'promised_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'assigned_technician_id' => ['nullable', 'exists:users,id'],
            'job_type' => ['required', 'string', 'max:50', 'exists:job_types,code'],
            'complaint' => ['required', 'string'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'photos.*' => ['nullable', 'image', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'accessories' => ['nullable', 'array'],
            'accessories.*.item_code' => ['nullable', 'string', 'max:50'],
            'accessories.*.name' => ['nullable', 'string', 'max:100'],
            'accessories.*.quantity' => ['nullable', 'string', 'max:20'],
        ], [
            'existing_barcode.required_if' => 'Scan or enter an existing barcode/tag, or choose Generate New Barcode.',
            'existing_barcode.unique' => 'This barcode/tag is already assigned to another motor.',
        ]);

        // Mandatory rating: HP or kW required
        if (empty($data['rating_kw']) && empty($data['rating_hp'])) {
            $err = 'Motor rating is required. Please provide either Rating (HP) or Rating (kW).';
            if ($request->wantsJson()) {
                return response()->json(['message' => $err], 422);
            }
            return back()->withErrors(['rating_hp' => $err])->withInput();
        }

        // Handle photos upload
        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('motor_photos', 'public');
                    $photoPaths[] = '/storage/' . $path;
                }
            }
        }

        $assignedTechnician = $data['assigned_technician_id'] ?? null;
        unset($data['assigned_technician_id']);
        $promisedDays = $data['promised_days'] ?? null;
        unset($data['promised_days']);
        $data['promised_date'] = $promisedDays ? now()->addDays((int) $promisedDays)->toDateString() : null;
        $data['vendor_code'] = Customer::whereKey($data['customer_id'])->value('vendor_code');
        $data['accessories'] = AccessoryList::fromRequest($request->input('accessories'));

        return DB::transaction(function () use ($data, $request, $photoPaths, $assignedTechnician) {
            $motorId = CodeGenerator::next('motors', 'motor_id', 'MTR');
            $jobId = CodeGenerator::next('job_cards', 'job_id', 'JOB');
            $barcode = !empty($data['existing_barcode']) ? $data['existing_barcode'] : "BC-{$motorId}";

            unset($data['existing_barcode'], $data['barcode_mode']);
            $data['location_id'] = null;
            $data['motor_id'] = $motorId;
            $data['customer_serial_no'] = CodeGenerator::nextPlain('motors', 'customer_serial_no', 'KENG', 2);
            $data['barcode'] = $barcode;
            $data['photos'] = $photoPaths;
            $data['status'] = 'RECEIVED';
            $data['received_date'] = now();
            $data['received_by'] = Auth::id();
            $data['is_active'] = true;

            $motor = Motor::create($data);

            // Auto-create Job Card
            $jobCard = JobCard::create([
                'job_id' => $jobId,
                'motor_id' => $motor->id,
                'initial_condition' => $data['complaint'],
                'assigned_technician_id' => $assignedTechnician,
                'status' => 'open',
                'created_by' => Auth::id(),
            ]);

            \App\Services\RepairWorkDetailsConfig::syncProcessActivities($jobCard);

            // Record initial movement
            MotorMovement::create([
                'motor_id' => $motor->id,
                'from_status' => null,
                'to_status' => 'RECEIVED',
                'from_location_id' => null,
                'to_location_id' => $motor->location_id,
                'remarks' => 'Inward receipt created',
                'moved_by' => Auth::id(),
                'moved_at' => now(),
            ]);

            AuditService::log(
                action: 'motor_inward',
                module: 'motors',
                recordType: Motor::class,
                recordId: $motor->id,
                newValues: $motor->toArray()
            );

            MotorChangeHistoryService::record($motor, [], $motor->toArray(), true);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Motor inward receipt and Job Card generated successfully.',
                    'motor' => $motor->load('customer', 'jobCard'),
                ], 201);
            }

            return redirect()->route('motors.show', $motor->id)
                ->with('success', "Motor {$motorId} and Job Card {$jobId} created successfully!");
        });
    }

    public function show(Motor $motor): View
    {
        $motor->load([
            'customer',
            'jobType',
            'location',
            'receiver',
            'jobCard.processActivities.process',
            'jobCard.processActivities.technician',
            'movements.fromLocation',
            'movements.toLocation',
            'movements.mover',
            'movements.reason',
            'stockTransactions.material',
            'stockTransactions.lot',
            'testRecords.tester',
            'dispatch.dispatcher',
            'changeHistories.changedBy',
        ]);

        return view('motors.show', compact('motor'));
    }

    public function edit(Motor $motor): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $jobTypes = JobType::where('is_active', true)->orderBy('name')->get();
        $technicians = \App\Models\User::where('is_active', true)->orderBy('name')->get();

        return view('motors.edit', compact('motor', 'customers', 'locations', 'jobTypes', 'technicians'));
    }

    public function update(Request $request, Motor $motor): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'customer_serial_no' => ['nullable', 'string', 'max:100'],
            'vendor_number' => ['nullable', 'string', 'max:50'],
            'gate_pass_number' => ['nullable', 'string', 'max:50'],
            'plant_area' => ['nullable', 'string', 'max:100'],
            'vendor_code' => ['nullable', 'string', 'max:50'],
            'work_order_number' => ['nullable', 'string', 'max:50'],
            'work_order_date' => ['nullable', 'date'],
            'gate_pass_date' => ['nullable', 'date'],
            'extra_details' => ['nullable', 'string', 'max:2000'],
            'motor_serial_no' => ['nullable', 'string', 'max:100'],
            'party_item_code' => ['nullable', 'string', 'max:100'],
            'bearing_number' => ['nullable', 'string', 'max:100'],
            'bearing_number_nde' => ['nullable', 'string', 'max:100'],
            'bearing_type' => ['nullable', 'string', 'max:100'],
            'technical_specifications' => ['nullable', 'string', 'max:2000'],
            'insulation_class' => ['nullable', 'string', 'max:20'],
            'make' => ['required', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'rating_kw' => ['nullable', 'numeric', 'min:0'],
            'rating_hp' => ['nullable', 'numeric', 'min:0'],
            'rpm' => ['nullable', 'integer', 'min:0'],
            'voltage' => ['nullable', 'string', 'max:20'],
            'current_rating' => ['nullable', 'string', 'max:20'],
            'frame_size' => ['nullable', 'string', 'max:30'],
            'phase' => ['nullable', 'in:1,3'],
            'poles' => ['nullable', 'integer', 'min:2', 'max:24'],
            'frequency' => ['nullable', 'string', 'max:20'],
            'mounting' => ['nullable', 'string', 'max:30'],
            'promised_date' => ['nullable', 'date'],
            'job_type' => ['required', 'string', 'max:50', 'exists:job_types,code'],
            'complaint' => ['required', 'string'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'photos.*' => ['nullable', 'image', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'accessories' => ['nullable', 'array'],
            'accessories.*.item_code' => ['nullable', 'string', 'max:50'],
            'accessories.*.name' => ['nullable', 'string', 'max:100'],
            'accessories.*.quantity' => ['nullable', 'string', 'max:20'],
            'accessories.*.returned' => ['nullable'],
        ]);

        if (empty($data['rating_kw']) && empty($data['rating_hp'])) {
            return back()->withErrors(['rating_hp' => 'Motor rating is required. Please provide either Rating (HP) or Rating (kW).'])->withInput();
        }

        $photos = is_array($motor->photos) ? $motor->photos : [];
        $removePhotos = $request->input('remove_photos', []);
        if (is_array($removePhotos) && count($removePhotos) > 0) {
            $photos = array_values(array_diff($photos, $removePhotos));
        }
        unset($data['remove_photos']);
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                if ($file && $file->isValid()) {
                    $photos[] = '/storage/' . $file->store('motor_photos', 'public');
                }
            }
        }

        $before = $motor->toArray();
        $data['vendor_code'] = Customer::whereKey($data['customer_id'])->value('vendor_code');
        $data['accessories'] = AccessoryList::fromRequest($request->input('accessories'));
        $data['photos'] = $photos;

        DB::transaction(function () use ($motor, $data, $before) {
            $motor->update($data);
            $fresh = $motor->fresh();
            MotorChangeHistoryService::record($fresh, $before, $fresh->toArray());
            AuditService::log('motor_update', 'motors', Motor::class, $motor->id, $before, $fresh->toArray());
        });

        return redirect()->route('motors.show', $motor)->with('success', "Motor {$motor->motor_id} details updated.");
    }

    public function movement(): View
    {
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $reasons = Reason::where('is_active', true)->orderBy('description')->get();
        $activeMotors = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])
            ->with(['customer', 'location'])
            ->orderByDesc('id')
            ->get();

        return view('motors.movement', compact('locations', 'reasons', 'activeMotors'));
    }

    public function move(Request $request, Motor $motor): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:RECEIVED,INSPECTION,DISMANTLING,REWINDING,MECHANICAL_REPAIR,MACHINING,BALANCING,VARNISHING_VPI,TESTING,REWORK,FINISHED,READY_FOR_DISPATCH,CANCELLED'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'remarks' => ['nullable', 'string'],
            'reason_id' => ['nullable', 'exists:reasons,id'],
        ]);

        // Cannot move a motor that has already left / been cancelled
        if (in_array($motor->status, ['DISPATCHED', 'CANCELLED'], true)) {
            return response()->json([
                'message' => "Cannot move Motor {$motor->motor_id}: status is {$motor->status}. Use Dispatch screen for outward, or open a new job for re-entry.",
            ], 409);
        }

        // DISPATCHED is only allowed via Dispatch module (PASS test + final inspection)
        if (($request->input('status') === 'DISPATCHED') || ($data['status'] === 'DISPATCHED')) {
            return response()->json([
                'message' => 'Cannot set DISPATCHED from Stage Movement. Use the Outward Dispatch screen so testing and final inspection rules are enforced.',
            ], 422);
        }

        // Mandatory reason for exceptions/rework/cancel
        if (in_array($data['status'], ['REWORK', 'CANCELLED']) && empty($data['reason_id'])) {
            return response()->json([
                'message' => "Reason code is mandatory when moving a motor to {$data['status']} status.",
            ], 422);
        }

        $oldStatus = $motor->status;
        $oldLocation = $motor->location_id;

        $motor->status = $data['status'];
        if (isset($data['location_id'])) {
            $motor->location_id = $data['location_id'];
        }
        $motor->save();

        // Keep Job Card in sync when cancelling via movement
        $motor->loadMissing('jobCard');
        if ($data['status'] === 'CANCELLED' && $motor->jobCard && $motor->jobCard->status !== 'cancelled') {
            $motor->jobCard->status = 'cancelled';
            $motor->jobCard->cancellation_reason_id = $data['reason_id'] ?? $motor->jobCard->cancellation_reason_id;
            $motor->jobCard->cancellation_remarks = $data['remarks'] ?? 'Cancelled via stage movement';
            $motor->jobCard->save();
        }
        if ($motor->jobCard) {
            \App\Services\RepairWorkDetailsConfig::syncProcessActivities($motor->jobCard);
        }

        MotorMovement::create([
            'motor_id' => $motor->id,
            'from_status' => $oldStatus,
            'to_status' => $data['status'],
            'from_location_id' => $oldLocation,
            'to_location_id' => $motor->location_id,
            'remarks' => $data['remarks'] ?? null,
            'reason_id' => $data['reason_id'] ?? null,
            'moved_by' => Auth::id(),
            'moved_at' => now(),
        ]);

        AuditService::log(
            action: 'motor_movement',
            module: 'motors',
            recordType: Motor::class,
            recordId: $motor->id,
            oldValues: ['status' => $oldStatus, 'location_id' => $oldLocation],
            newValues: ['status' => $motor->status, 'location_id' => $motor->location_id]
        );

        return response()->json([
            'message' => "Motor {$motor->motor_id} moved to {$motor->status} successfully.",
            'motor' => $motor->load('location'),
        ]);
    }

    public function findByBarcode(string $barcode): JsonResponse
    {
        $motor = Motor::with(['customer', 'location', 'jobCard'])
            ->where(function ($q) use ($barcode) {
                $q->where('barcode', $barcode)->orWhere('motor_id', $barcode);
            })
            ->first();

        if (!$motor) {
            return response()->json(['message' => 'Motor not found with barcode/ID.'], 404);
        }

        return response()->json($motor);
    }
}

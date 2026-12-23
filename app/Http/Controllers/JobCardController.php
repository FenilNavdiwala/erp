<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Motor;
use App\Models\MotorChangeHistory;
use App\Models\MotorMovement;
use App\Models\Process;
use App\Models\ProcessActivity;
use App\Models\Quotation;
use App\Models\Reason;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorWorkPrice;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use App\Services\Money;
use App\Services\MotorChecklistConfig;
use App\Services\RepairWorkDetailsConfig;
use App\Services\RewindingAccessService;
use App\Support\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobCardController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = JobCard::with([
            'motor.customer',
            'motor.location',
            'motor.jobType',
            'dismantlingTechnician',
            'finalInspector',
            'processActivities.process',
        ])->orderByDesc('id');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('job_id', 'like', "%{$s}%")
                    ->orWhereHas('motor', function ($mq) use ($s) {
                        $mq->where('motor_id', 'like', "%{$s}%")
                            ->orWhere('barcode', 'like', "%{$s}%")
                            ->orWhere('customer_serial_no', 'like', "%{$s}%")
                            ->orWhere('make', 'like', "%{$s}%")
                            ->orWhereHas('customer', function ($cq) use ($s) {
                                $cq->where('name', 'like', "%{$s}%");
                            });
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('technician_id')) {
            $techId = $request->technician_id;
            $query->where(function ($q) use ($techId) {
                $q->where('dismantling_technician_id', $techId)
                    ->orWhereHas('processActivities', function ($pq) use ($techId) {
                        $pq->where('technician_id', $techId);
                    });
            });
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            $jobCards = $query->paginate(25);
            return ApiResponse::success($jobCards, 'Job cards fetched successfully.');
        }

        $jobCards = collect();
        $technicians = User::where('is_active', true)->orderBy('name')->get();

        return view('job_cards.index', compact('jobCards', 'technicians'));
    }

    public function mine(Request $request): View
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(403);
        }

        $query = JobCard::with(['motor.customer', 'motor.jobType', 'assignedTechnician', 'dismantlingTechnician'])
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->orderByDesc('id');

        $canSeeAll = $user->isSuperAdmin() || ($user->hasPermission('job_cards.view') && !$user->hasRole('technician'));
        if (!$canSeeAll || $request->boolean('mine')) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_technician_id', $user->id)
                    ->orWhere('dismantling_technician_id', $user->id)
                    ->orWhereHas('processActivities', fn ($activity) => $activity->where('technician_id', $user->id));
            });
        }

        $jobCards = $query->paginate(25)->withQueryString();

        return view('job_cards.mine', compact('jobCards', 'canSeeAll'));
    }

    public function show(JobCard $jobCard): View|JsonResponse
    {
        RepairWorkDetailsConfig::syncProcessActivities($jobCard);

        $jobCard->load([
            'motor.customer',
            'motor.location',
            'motor.receiver',
            'motor.changeHistories.changedBy',
            'dismantlingTechnician',
            'finalInspector',
            'cancellationReason',
            'creator',
            'processActivities.process',
            'processActivities.technician',
            'stockTransactions.material',
            'stockTransactions.lot',
            'stockTransactions.performer',
            'testRecords.tester',
            'dispatch.dispatcher',
        ]);

        $processes = Process::withoutGlobalScope('organization')->where('is_active', true)->orderBy('sequence_order')->get();
        $technicians = User::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
        $reasons = Reason::where('is_active', true)->orderBy('description')->get();
        $consumptionRows = $jobCard->motor ? $jobCard->motor->consumptionRows() : [];
        $motorTypes = MotorChecklistConfig::motorTypes();
        $motorChecklists = MotorChecklistConfig::checklists();
        $isRewindingUnlocked = RewindingAccessService::isUnlocked(request(), $jobCard);
        if (!request()->wantsJson() && request('tab') !== 'rewinding' && $isRewindingUnlocked) {
            RewindingAccessService::lock(request(), $jobCard);
            $isRewindingUnlocked = false;
        }
        $authUser = Auth::user();
        $canChangeRewindingPassword = RewindingAccessService::canChangePassword($authUser instanceof User ? $authUser : null);
        $canManageQuotations = $authUser instanceof User
            && ($authUser->hasRole('admin') || $authUser->isSuperAdmin());
        $vendors = $canManageQuotations
            ? Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        if (request()->wantsJson()) {
            $jobCardPayload = $jobCard->toArray();
            if (!$isRewindingUnlocked) {
                $jobCardPayload['winding_details'] = null;
                $jobCardPayload['rewinding_data'] = null;
            }

            return response()->json([
                'job_card' => $jobCardPayload,
                'consumption' => $consumptionRows,
                'motor_types' => $motorTypes,
                'motor_checklists' => $motorChecklists,
                'rewinding_locked' => !$isRewindingUnlocked,
                'can_change_rewinding_password' => $canChangeRewindingPassword,
            ]);
        }

        return view('job_cards.show', compact(
            'jobCard',
            'processes',
            'technicians',
            'customers',
            'reasons',
            'consumptionRows',
            'motorTypes',
            'motorChecklists',
            'isRewindingUnlocked',
            'canChangeRewindingPassword',
            'canManageQuotations',
            'vendors'
        ));
    }

    public function print(JobCard $jobCard): View
    {
        $jobCard->load([
            'motor.customer',
            'motor.location',
            'motor.receiver',
            'dismantlingTechnician',
            'finalInspector',
            'cancellationReason',
            'creator',
            'processActivities.process',
            'processActivities.technician',
            'stockTransactions.material',
            'stockTransactions.lot',
            'stockTransactions.performer',
            'testRecords.tester',
            'dispatch.dispatcher',
        ]);

        $consumptionRows = $jobCard->motor ? $jobCard->motor->consumptionRows() : [];
        $isRewindingUnlocked = RewindingAccessService::isUnlocked(request(), $jobCard);

        return view('job_cards.print', compact('jobCard', 'consumptionRows', 'isRewindingUnlocked'));
    }

    public function pdf(JobCard $jobCard): Response
    {
        RepairWorkDetailsConfig::syncProcessActivities($jobCard);
        $jobCard->load([
            'motor.customer',
            'processActivities.process',
            'processActivities.technician',
        ]);
        $pdf = Pdf::loadView('job_cards.pdf', compact('jobCard'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("fir_{$jobCard->job_id}.pdf");
    }

    public function update(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        $photoFields = [
            'initial_inspection_photos',
            'dismantling_photos',
            'winding_photos',
            'mechanical_photos',
        ];

        $motorTypes = MotorChecklistConfig::motorTypes();

        $data = $request->validate([
            'motor_type' => ['nullable', 'string', Rule::in(array_keys($motorTypes))],
            'initial_condition' => ['nullable', 'string'],
            'inspection_remarks' => ['nullable', 'string'],
            'initial_inspection_done' => ['nullable', 'boolean'],
            'dismantling_date' => ['nullable', 'date'],
            'dismantling_technician_id' => ['nullable', 'exists:users,id'],
            'dismantling_observations' => ['nullable', 'string'],
            'dismantling_required' => ['nullable', 'boolean'],
            'rewinding_required' => ['nullable', 'boolean'],
            'mechanical_work' => ['nullable', 'string'],
            'mechanical_repair_required' => ['nullable', 'boolean'],
            'section_checklist' => ['nullable', 'array'],
            'section_checklist.*' => ['nullable', 'array'],
            'section_checklist.*.*' => ['nullable', 'in:0,1'],
            'assigned_technician_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', 'in:open,in_progress,completed,closed,cancelled'],
            'initial_inspection_photos.*' => ['nullable', 'image', 'max:5120'],
            'dismantling_photos.*' => ['nullable', 'image', 'max:5120'],
            'winding_photos.*' => ['nullable', 'image', 'max:5120'],
            'mechanical_photos.*' => ['nullable', 'image', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['nullable', 'array'],
            'repair_report' => ['nullable', 'array'],
            'balancing_report_image' => ['nullable', 'image', 'max:5120'],
            'remove_balancing_report_image' => ['nullable', 'boolean'],
        ]);

        $selectedMotorType = $data['motor_type'] ?? $jobCard->motor_type;
        $previousChecklist = is_array($jobCard->section_checklist) ? $jobCard->section_checklist : [];
        if ($request->has('section_checklist') || array_key_exists('motor_type', $data)) {
            $allowedSections = MotorChecklistConfig::forMotorType($selectedMotorType);
            $normalizedChecklist = [];
            foreach ($allowedSections as $sectionKey => $items) {
                $submittedSection = $request->input("section_checklist.{$sectionKey}", []);
                if (!is_array($submittedSection)) {
                    continue;
                }
                foreach ($items as $itemKey => $itemLabel) {
                    if (array_key_exists($itemKey, $submittedSection) && in_array((string) $submittedSection[$itemKey], ['0', '1'], true)) {
                        $normalizedChecklist[$sectionKey][$itemKey] = (string) $submittedSection[$itemKey];
                    }
                }
            }
            $data['section_checklist'] = $normalizedChecklist;
        } else {
            unset($data['section_checklist']);
        }

        foreach ($photoFields as $field) {
            unset($data[$field]);
            $existing = is_array($jobCard->{$field}) ? $jobCard->{$field} : [];
            $toRemove = $request->input("remove_photos.{$field}", []);
            if (is_array($toRemove) && count($toRemove) > 0) {
                $existing = array_values(array_diff($existing, $toRemove));
            }
            if ($request->hasFile($field)) {
                foreach ($request->file($field) as $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store('job_card_photos', 'public');
                        $existing[] = '/storage/' . $path;
                    }
                }
            }
            if ($request->hasFile($field) || (is_array($toRemove) && count($toRemove) > 0)) {
                $data[$field] = $existing;
            }
        }
        unset($data['remove_photos'], $data['balancing_report_image'], $data['remove_balancing_report_image'], $data['repair_report']);

        if ($request->has('repair_report') || $request->hasFile('balancing_report_image') || $request->boolean('remove_balancing_report_image')) {
            $existingReport = is_array($jobCard->repair_report_data) ? $jobCard->repair_report_data : [];
            $submittedReport = is_array($request->input('repair_report')) ? $request->input('repair_report') : [];
            $mergedReport = array_replace_recursive($existingReport, $submittedReport);

            // Ensure unchecked checkbox arrays (job_scope, shaft_repair_scope.items) and dynamic custom rows are synced when form is submitted
            if ($request->has('repair_report')) {
                $mergedReport['motor_details']['job_scope'] = array_values((array) ($submittedReport['motor_details']['job_scope'] ?? []));
                $mergedReport['shaft_repair_scope']['items'] = array_values((array) ($submittedReport['shaft_repair_scope']['items'] ?? []));

                $filterCustomRows = static function (mixed $rows): array {
                    if (!is_array($rows)) {
                        return [];
                    }

                    return array_values(array_filter($rows, static function ($row) {
                        if (!is_array($row)) {
                            return false;
                        }
                        foreach ($row as $k => $v) {
                            if ($k === 'checked' || $k === 'for_quotation') {
                                continue;
                            }
                            if (trim((string) $v) !== '') {
                                return true;
                            }
                        }

                        return false;
                    }));
                };

                foreach ([
                    'visual_inspection',
                    'electrical_tests',
                    'core_test',
                    'dismantling_mechanical',
                    'mechanical_measurements',
                    'shaft_repair_scope',
                ] as $sectionKey) {
                    $mergedReport[$sectionKey]['custom'] = $filterCustomRows(
                        $submittedReport[$sectionKey]['custom'] ?? []
                    );
                }
            }

            if ($request->boolean('remove_balancing_report_image')) {
                unset($mergedReport['rotor_balancing']['report_image']);
            }
            if ($request->hasFile('balancing_report_image') && $request->file('balancing_report_image')->isValid()) {
                $path = $request->file('balancing_report_image')->store('job_card_photos', 'public');
                $mergedReport['rotor_balancing']['report_image'] = '/storage/' . $path;
            }

            $data['repair_report_data'] = $mergedReport;

            // Sync summary flags & fields from the structured report
            $md = $mergedReport['motor_details'] ?? [];
            $approval = $mergedReport['approval'] ?? [];
            $jobScopes = array_map('strtolower', (array) ($md['job_scope'] ?? []));
            $recAction = strtolower((string) ($approval['recommended_action'] ?? ''));
            $disposition = strtolower((string) ($approval['overall_disposition'] ?? ''));
            $isRejected = str_contains($disposition, 'reject') || $recAction === 'reject';

            if (!array_key_exists('initial_condition', $data) && !empty($md['reported_problem'])) {
                $data['initial_condition'] = $md['reported_problem'];
            }
            if (!array_key_exists('inspection_remarks', $data) && !empty($mergedReport['core_test']['inspection_remark'])) {
                $data['inspection_remarks'] = $mergedReport['core_test']['inspection_remark'];
            }
            if (!array_key_exists('rewinding_required', $data)) {
                $firMentionsRewinding = in_array('rewinding', $jobScopes, true)
                    || in_array('both', $jobScopes, true)
                    || in_array('overhauling', $jobScopes, true)
                    || in_array($recAction, ['rewind', 'overhaul'], true);
                $firExcludesRewinding = $isRejected
                    || ($jobScopes !== [] && !$firMentionsRewinding)
                    || $recAction === 'repair';
                if ($firMentionsRewinding && !$isRejected) {
                    $data['rewinding_required'] = true;
                } elseif ($firExcludesRewinding) {
                    $data['rewinding_required'] = false;
                }
            }
            if (!array_key_exists('mechanical_repair_required', $data)) {
                $shaftItems = (array) ($mergedReport['shaft_repair_scope']['items'] ?? []);
                $hasCustomShaft = collect($mergedReport['shaft_repair_scope']['custom'] ?? [])
                    ->contains(fn ($r) => !empty($r['checked']) && trim((string) ($r['label'] ?? '')) !== '');
                $firMentionsMechanical = count($shaftItems) > 0
                    || $hasCustomShaft
                    || trim((string) ($mergedReport['shaft_repair_scope']['others_text'] ?? '')) !== ''
                    || in_array('major_repair', $jobScopes, true)
                    || in_array('both', $jobScopes, true)
                    || in_array('overhauling', $jobScopes, true)
                    || $recAction === 'repair';
                $firExcludesMechanical = $isRejected
                    || ($jobScopes !== [] && !$firMentionsMechanical)
                    || $recAction === 'rewind';
                if ($firMentionsMechanical && !$isRejected) {
                    $data['mechanical_repair_required'] = true;
                } elseif ($firExcludesMechanical) {
                    $data['mechanical_repair_required'] = false;
                }
            }
            if (!array_key_exists('dismantling_required', $data)) {
                $hasDismantling = collect($mergedReport['dismantling_mechanical'] ?? [])->contains(fn ($r) => !empty($r['condition']))
                    || collect($mergedReport['dismantling_mechanical']['custom'] ?? [])->contains(fn ($r) => !empty($r['condition']) || trim((string) ($r['label'] ?? '')) !== '');
                if ($hasDismantling) {
                    $data['dismantling_required'] = true;
                }
            }
            if (!array_key_exists('initial_inspection_done', $data)) {
                $hasVisual = collect($mergedReport['visual_inspection'] ?? [])->contains(fn ($r) => !empty($r['condition']))
                    || collect($mergedReport['visual_inspection']['custom'] ?? [])->contains(fn ($r) => !empty($r['condition']) || trim((string) ($r['label'] ?? '')) !== '');
                if ($hasVisual || !empty($approval['inspected_by'])) {
                    $data['initial_inspection_done'] = true;
                }
            }

            // Sync editable motor fields in Section A back to the Motor record
            if ($jobCard->motor && is_array($md) && count($md) > 0) {
                $motorUpdates = [];
                foreach ([
                    'customer_id' => 'customer_id',
                    'work_order_number' => 'work_order_number',
                    'make' => 'make',
                    'rating_kw' => 'rating_kw',
                    'voltage' => 'voltage',
                    'current_rating' => 'current_rating',
                    'rpm' => 'rpm',
                    'poles' => 'poles',
                    'motor_serial_no' => 'motor_serial_no',
                    'frame_size' => 'frame_size',
                    'mounting' => 'mounting',
                    'insulation_class' => 'insulation_class',
                    'plant_area' => 'plant_area',
                    'complaint' => 'reported_problem',
                ] as $motorCol => $reportKey) {
                    if (array_key_exists($reportKey, $md) && $md[$reportKey] !== null && $md[$reportKey] !== '') {
                        $motorUpdates[$motorCol] = $md[$reportKey];
                    }
                }
                if (!empty($motorUpdates)) {
                    $jobCard->motor->update($motorUpdates);
                }
            }
        }

        $beforeState = $jobCard->toArray();
        $oldValues = $jobCard->only(array_keys($data));
        $jobCard->update($data);
        $this->recordJobCardWorkHistory($jobCard, $beforeState, $previousChecklist, $motorTypes);
        RepairWorkDetailsConfig::syncProcessActivities($jobCard);

        AuditService::log(
            action: 'job_card_update',
            module: 'job_cards',
            recordType: JobCard::class,
            recordId: $jobCard->id,
            oldValues: $oldValues,
            newValues: $jobCard->only(array_keys($data))
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Job Card updated successfully.',
                'job_card' => $jobCard->fresh(),
            ]);
        }

        return redirect()->route('job-cards.index')
            ->with('success', "Job Card {$jobCard->job_id} updated successfully.");
    }

    public function addProcessActivity(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'process_id' => ['required', 'exists:processes,id'],
            'technician_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:pending,in_progress,completed,skipped'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
        ]);

        $existingActivity = ProcessActivity::where('job_card_id', $jobCard->id)
            ->where('process_id', $data['process_id'])
            ->first();

        $activity = ProcessActivity::updateOrCreate(
            [
                'job_card_id' => $jobCard->id,
                'process_id' => $data['process_id'],
            ],
            [
                'technician_id' => $data['technician_id'] ?? $existingActivity?->technician_id ?? Auth::id(),
                'assigned_user_ids' => $existingActivity?->assigned_user_ids,
                'status' => $data['status'],
                'is_manual_override' => true,
                'started_at' => $data['started_at'] ?? ($data['status'] === 'in_progress' ? now() : null),
                'completed_at' => $data['completed_at'] ?? ($data['status'] === 'completed' ? now() : null),
                'remarks' => $data['remarks'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        // Advance or complete Job Card status based on Process Activity
        $processName = $activity->process?->name;
        if ($processName === 'Complete' && $data['status'] === 'completed') {
            $jobCard->status = 'completed';
            $jobCard->save();

            RepairWorkDetailsConfig::syncProcessActivities($jobCard);
        } elseif ($jobCard->status === 'open' && in_array($data['status'], ['in_progress', 'completed'])) {
            $jobCard->status = 'in_progress';
            $jobCard->save();

            RepairWorkDetailsConfig::syncProcessActivities($jobCard);
        }

        AuditService::log(
            action: 'process_activity_log',
            module: 'job_cards',
            recordType: ProcessActivity::class,
            recordId: $activity->id,
            newValues: $activity->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Process activity logged successfully.',
                'activity' => $activity->load('process', 'technician'),
            ], 201);
        }

        return redirect()->route('job-cards.show', ['jobCard' => $jobCard->id, 'tab' => 'process-activity'])
            ->with('success', 'Process activity recorded successfully.');
    }

    public function assignProcessActivityUsers(Request $request, JobCard $jobCard, Process $process): JsonResponse
    {
        $data = $request->validate([
            'assigned_user_ids' => ['nullable', 'array'],
            'assigned_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $userIds = collect($data['assigned_user_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $existing = ProcessActivity::where('job_card_id', $jobCard->id)
            ->where('process_id', $process->id)
            ->first();

        $activity = ProcessActivity::updateOrCreate(
            [
                'job_card_id' => $jobCard->id,
                'process_id' => $process->id,
            ],
            [
                'assigned_user_ids' => $userIds,
                'technician_id' => $userIds[0] ?? $existing?->technician_id ?? Auth::id(),
                'status' => $existing?->status ?? 'pending',
                'is_manual_override' => $existing?->is_manual_override ?? false,
                'created_by' => $existing?->created_by ?? Auth::id(),
            ]
        );

        $assignedUsers = !empty($userIds)
            ? User::whereIn('id', $userIds)->orderBy('name')->get(['id', 'name'])
            : collect();

        AuditService::log(
            action: 'process_activity_assign',
            module: 'job_cards',
            recordType: ProcessActivity::class,
            recordId: $activity->id,
            newValues: ['assigned_user_ids' => $userIds]
        );

        return response()->json([
            'message' => 'Assigned users updated.',
            'assigned_user_ids' => $userIds,
            'assigned_users' => $assignedUsers,
        ]);
    }

    public function syncStages(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        $result = RepairWorkDetailsConfig::syncProcessActivities($jobCard);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Process stages synchronized from Repair & Work Details.',
                'result' => $result,
            ]);
        }

        return redirect()->route('job-cards.show', ['jobCard' => $jobCard->id, 'tab' => 'process-activity'])
            ->with('success', "Process stages synchronized ({$result['created']} added, {$result['updated']} updated).");
    }

    public function generateQuotation(Request $request, JobCard $jobCard): RedirectResponse
    {
        if ($request->has('repair_report') || $request->has('motor_type')) {
            $this->update($request, $jobCard);
        }

        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
        ]);
        $vendor = Supplier::where('is_active', true)->findOrFail($data['supplier_id']);
        $jobCard = $jobCard->fresh(['motor.customer']);
        $motor = $jobCard->motor;
        if (!$motor || !$motor->customer_id) {
            return back()->with('error', 'Motor and Customer are required to generate a Quotation.');
        }

        $items = RepairWorkDetailsConfig::buildQuotationItemsFromJobCard($jobCard);
        if ($items === []) {
            return back()->with('error', 'Select at least one "For Quotation" item in Sections B, E, G, or enable Dynamic Balancing.');
        }

        $prices = VendorWorkPrice::where('supplier_id', $vendor->id)
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (VendorWorkPrice $price) => $this->vendorWorkPriceKey($price->category, $price->description));
        $missingPrices = [];
        foreach ($items as &$item) {
            $price = $prices->get($this->vendorWorkPriceKey($item['category'], $item['description']));
            if (!$price) {
                $missingPrices[] = $item['description'];
                continue;
            }
            $item['vendor_work_price_id'] = $price->id;
            $item['quantity'] = (float) $price->quantity;
            $item['unit'] = $price->unit;
            $item['rate'] = (float) $price->rate;
            $item['category'] = $price->category;
            $item['work_type'] = $price->work_type ?: $item['work_type'];
        }
        unset($item);

        if ($missingPrices !== []) {
            return back()->with('error', 'Add active pre-list rates for this vendor before generating the quotation: ' . implode(', ', $missingPrices));
        }

        $motorTypes = MotorChecklistConfig::motorTypes();
        $typeLabel = $motorTypes[$jobCard->motor_type ?? 'squirrel_cage'] ?? 'LT Motor';
        $manualRef = trim((string) ($jobCard->repair_report_data['quotation']['ref_no'] ?? ''));

        $quotation = DB::transaction(function () use ($jobCard, $motor, $items, $typeLabel, $manualRef, $vendor) {
            $gstPercent = (float) config('erp.default_gst_percent', 18);
            $itemsTotal = array_sum(array_map(
                fn (array $line) => round($line['quantity'] * $line['rate'], 2),
                $items
            ));
            $totals = Money::totals($itemsTotal, $gstPercent);

            $existingDraft = $manualRef !== ''
                ? Quotation::where('quotation_no', $manualRef)->first()
                : null;

            if ($existingDraft && (int) $existingDraft->job_card_id === (int) $jobCard->id && $existingDraft->status === 'draft') {
                $existingDraft->items()->delete();
                foreach ($items as $line) {
                    $amount = round($line['quantity'] * $line['rate'], 2);
                    $existingDraft->items()->create([
                        'vendor_work_price_id' => $line['vendor_work_price_id'],
                        'category' => $line['category'],
                        'description' => $line['description'],
                        'fir_observation' => $line['fir_observation'],
                        'work_type' => $line['work_type'],
                        'quantity' => $line['quantity'],
                        'unit' => $line['unit'],
                        'rate' => $line['rate'],
                        'amount' => $amount,
                        'remarks' => $line['remarks'] ?? null,
                    ]);
                }
                $totals = Money::totals($itemsTotal + (float) $existingDraft->labour_amount, (float) $existingDraft->gst_percent);
                $existingDraft->update([
                    'supplier_id' => $vendor->id,
                    'customer_ref_no' => $motor->work_order_number,
                    'subject' => "Quotation for Repair & Rewinding of {$typeLabel}",
                    'taxable_amount' => $totals['taxable_amount'],
                    'gst_amount' => $totals['gst_amount'],
                    'total' => $totals['total'],
                ]);

                return $existingDraft;
            }

            $quotationNo = ($manualRef !== '' && !$existingDraft)
                ? $manualRef
                : CodeGenerator::next('quotations', 'quotation_no', 'QT');

            $quotation = Quotation::create([
                'quotation_no' => $quotationNo,
                'customer_id' => $motor->customer_id,
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard->id,
                'supplier_id' => $vendor->id,
                'fir_ref_no' => $jobCard->job_id,
                'customer_ref_no' => $motor->work_order_number,
                'subject' => "Quotation for Repair & Rewinding of {$typeLabel}",
                'quotation_date' => now()->toDateString(),
                'valid_until' => now()->addDays(15)->toDateString(),
                'status' => 'draft',
                'labour_amount' => 0,
                'taxable_amount' => $totals['taxable_amount'],
                'gst_percent' => $totals['gst_percent'],
                'gst_amount' => $totals['gst_amount'],
                'total' => $totals['total'],
                'notes' => "This quotation is based on the inspection and findings of FIR No. {$jobCard->job_id}.\nAny additional work, if required during dismantling / repair, will be quoted separately after your approval.",
                'work_coverage' => RepairWorkDetailsConfig::defaultWorkCoverage(),
                'exclusions' => RepairWorkDetailsConfig::defaultExclusions(),
                'terms_conditions' => RepairWorkDetailsConfig::defaultTermsConditions(),
                'created_by' => Auth::id(),
            ]);

            foreach ($items as $line) {
                $quotation->items()->create([
                    'vendor_work_price_id' => $line['vendor_work_price_id'],
                    'category' => $line['category'],
                    'description' => $line['description'],
                    'fir_observation' => $line['fir_observation'],
                    'work_type' => $line['work_type'],
                    'quantity' => $line['quantity'],
                    'unit' => $line['unit'],
                    'rate' => $line['rate'],
                    'amount' => round($line['quantity'] * $line['rate'], 2),
                    'remarks' => $line['remarks'] ?? null,
                ]);
            }

            AuditService::log('quotation_create_from_fir', 'quotations', Quotation::class, $quotation->id, null, $quotation->toArray());

            return $quotation;
        });

        RepairWorkDetailsConfig::syncProcessActivities($jobCard);

        return redirect()->route('quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->quotation_no} generated using {$vendor->name}'s approved work pre-list.");
    }

    public function finalInspection(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'final_inspection_remarks' => ['required', 'string'],
            'decision' => ['required', 'in:approved,rework'],
            'warranty_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ]);

        return DB::transaction(function () use ($data, $request, $jobCard) {
            $isApproved = ($data['decision'] === 'approved');

            $jobCard->final_inspection_remarks = $data['final_inspection_remarks'];
            $jobCard->final_inspection_by = Auth::id();
            $jobCard->final_inspection_date = now();

            if ($isApproved) {
                $jobCard->status = 'completed';
                $days = array_key_exists('warranty_days', $data) && $data['warranty_days'] !== null
                    ? (int) $data['warranty_days']
                    : (int) config('erp.default_warranty_days');
                $jobCard->warranty_days = $days;
                $jobCard->warranty_until = now()->addDays($days)->toDateString();
            }
            $jobCard->save();

            RepairWorkDetailsConfig::syncProcessActivities($jobCard);

            // Sync motor status — do not demote READY_FOR_DISPATCH back to FINISHED
            if ($jobCard->motor) {
                $motor = $jobCard->motor;
                $oldStatus = $motor->status;

                if ($isApproved) {
                    $motor->warranty_days = $jobCard->warranty_days;
                    $motor->warranty_until = $jobCard->warranty_until;
                    $newStatus = ($oldStatus === 'READY_FOR_DISPATCH')
                        ? 'READY_FOR_DISPATCH'
                        : 'FINISHED';
                } else {
                    $newStatus = 'REWORK';
                }

                if ($oldStatus !== $newStatus) {
                    $motor->status = $newStatus;
                }
                $motor->save();

                if ($oldStatus !== $newStatus) {
                    MotorMovement::create([
                        'motor_id' => $motor->id,
                        'from_status' => $oldStatus,
                        'to_status' => $newStatus,
                        'from_location_id' => $motor->location_id,
                        'to_location_id' => $motor->location_id,
                        'remarks' => "Final inspection: {$data['decision']} by " . Auth::user()->name,
                        'moved_by' => Auth::id(),
                        'moved_at' => now(),
                    ]);
                } else {
                    // Still log inspection approval without status demotion
                    MotorMovement::create([
                        'motor_id' => $motor->id,
                        'from_status' => $oldStatus,
                        'to_status' => $oldStatus,
                        'from_location_id' => $motor->location_id,
                        'to_location_id' => $motor->location_id,
                        'remarks' => "Final inspection approved (status kept {$oldStatus}) by " . Auth::user()->name,
                        'moved_by' => Auth::id(),
                        'moved_at' => now(),
                    ]);
                }
            }

            AuditService::log(
                action: 'final_inspection',
                module: 'job_cards',
                recordType: JobCard::class,
                recordId: $jobCard->id,
                newValues: [
                    'decision' => $data['decision'],
                    'remarks' => $data['final_inspection_remarks'],
                    'inspector_id' => Auth::id(),
                ]
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Final inspection recorded ({$data['decision']}).",
                    'job_card' => $jobCard->fresh(),
                ]);
            }

            return redirect()->route('job-cards.show', $jobCard->id)
                ->with('success', "Final inspection recorded as " . strtoupper($data['decision']) . ".");
        });
    }

    public function cancel(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'cancellation_reason_id' => ['required', 'exists:reasons,id'],
            'cancellation_remarks' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($data, $request, $jobCard) {
            $jobCard->status = 'cancelled';
            $jobCard->cancellation_reason_id = $data['cancellation_reason_id'];
            $jobCard->cancellation_remarks = $data['cancellation_remarks'];
            $jobCard->save();

            RepairWorkDetailsConfig::syncProcessActivities($jobCard);

            if ($jobCard->motor) {
                $motor = $jobCard->motor;
                $oldStatus = $motor->status;
                $motor->status = 'CANCELLED';
                $motor->save();

                MotorMovement::create([
                    'motor_id' => $motor->id,
                    'from_status' => $oldStatus,
                    'to_status' => 'CANCELLED',
                    'from_location_id' => $motor->location_id,
                    'to_location_id' => $motor->location_id,
                    'remarks' => "Job Card cancelled: {$data['cancellation_remarks']}",
                    'reason_id' => $data['cancellation_reason_id'],
                    'moved_by' => Auth::id(),
                    'moved_at' => now(),
                ]);
            }

            AuditService::log(
                action: 'job_card_cancel',
                module: 'job_cards',
                recordType: JobCard::class,
                recordId: $jobCard->id,
                newValues: [
                    'status' => 'cancelled',
                    'reason_id' => $data['cancellation_reason_id'],
                    'remarks' => $data['cancellation_remarks'],
                ]
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Job Card {$jobCard->job_id} cancelled.",
                    'job_card' => $jobCard->fresh(),
                ]);
            }

            return redirect()->route('job-cards.show', $jobCard->id)
                ->with('warning', "Job Card {$jobCard->job_id} has been CANCELLED.");
        });
    }

    private function recordJobCardWorkHistory(
        JobCard $jobCard,
        array $beforeState,
        array $previousChecklist,
        array $motorTypes
    ): void {
        if (!$jobCard->motor_id) {
            return;
        }

        $rows = [];
        $afterState = $jobCard->fresh()->toArray();

        $oldType = $beforeState['motor_type'] ?? null;
        $newType = $afterState['motor_type'] ?? null;
        if ($oldType !== $newType) {
            $rows[] = [
                'section' => 'job_card_general',
                'field_name' => 'Motor Type',
                'previous_value' => $oldType ? ($motorTypes[$oldType] ?? $oldType) : null,
                'updated_value' => $newType ? ($motorTypes[$newType] ?? $newType) : null,
            ];
        }

        $scalarFields = [
            'initial_condition' => ['job_card_initial_inspection', 'Customer Complaint / Initial Condition'],
            'inspection_remarks' => ['job_card_initial_inspection', 'Receiving Inspection Remarks'],
            'initial_inspection_done' => ['job_card_initial_inspection', 'Initial Inspection Completed?'],
            'dismantling_observations' => ['job_card_dismantling', 'Dismantling Observations'],
            'dismantling_required' => ['job_card_dismantling', 'Dismantling Required?'],
            'winding_details' => ['job_card_rewinding', 'Winding Data & Specs'],
            'rewinding_required' => ['job_card_rewinding', 'Rewinding Required?'],
            'mechanical_work' => ['job_card_mechanical', 'Mechanical Work Details'],
            'mechanical_repair_required' => ['job_card_mechanical', 'Mechanical Repair / Machining Required?'],
            'status' => ['job_card_general', 'Job Card Status'],
        ];

        foreach ($scalarFields as $key => [$section, $label]) {
            $prev = $beforeState[$key] ?? null;
            $next = $afterState[$key] ?? null;
            if (is_bool($prev) || is_bool($next)) {
                $prevStr = $prev === null ? null : ($prev ? 'Yes' : 'No');
                $nextStr = $next === null ? null : ($next ? 'Yes' : 'No');
            } else {
                $prevStr = $prev === null || $prev === '' ? null : (string) $prev;
                $nextStr = $next === null || $next === '' ? null : (string) $next;
            }
            if ($prevStr === $nextStr) {
                continue;
            }
            $rows[] = [
                'section' => $section,
                'field_name' => $label,
                'previous_value' => $prevStr,
                'updated_value' => $nextStr,
            ];
        }

        $activeType = $newType ?: $oldType;
        $checklistConfig = MotorChecklistConfig::forMotorType($activeType);
        $afterChecklist = is_array($afterState['section_checklist'] ?? null) ? $afterState['section_checklist'] : [];

        foreach ($checklistConfig as $sectionKey => $items) {
            foreach ($items as $itemKey => $itemLabel) {
                $prevVal = $previousChecklist[$sectionKey][$itemKey] ?? null;
                $nextVal = $afterChecklist[$sectionKey][$itemKey] ?? null;
                if ((string) $prevVal === (string) $nextVal) {
                    continue;
                }
                $rows[] = [
                    'section' => 'job_card_' . $sectionKey,
                    'field_name' => $itemLabel,
                    'previous_value' => $prevVal === null ? null : ((string) $prevVal === '1' ? 'Yes' : 'No'),
                    'updated_value' => $nextVal === null ? null : ((string) $nextVal === '1' ? 'Yes' : 'No'),
                ];
            }
        }

        $photoSections = [
            'initial_inspection_photos' => ['job_card_initial_inspection', 'Initial Inspection Photos'],
            'dismantling_photos' => ['job_card_dismantling', 'Dismantling Photos'],
            'winding_photos' => ['job_card_rewinding', 'Rewinding Photos'],
            'mechanical_photos' => ['job_card_mechanical', 'Mechanical & Machining Photos'],
        ];
        foreach ($photoSections as $field => [$section, $label]) {
            $prevCount = is_array($beforeState[$field] ?? null) ? count($beforeState[$field]) : 0;
            $nextCount = is_array($afterState[$field] ?? null) ? count($afterState[$field]) : 0;
            if ($prevCount !== $nextCount) {
                $rows[] = [
                    'section' => $section,
                    'field_name' => $label,
                    'previous_value' => "{$prevCount} photo(s)",
                    'updated_value' => "{$nextCount} photo(s)",
                ];
            }
        }

        $prevRewindData = is_array($beforeState['rewinding_data'] ?? null) ? $beforeState['rewinding_data'] : [];
        $nextRewindData = is_array($afterState['rewinding_data'] ?? null) ? $afterState['rewinding_data'] : [];
        foreach (self::rewindingDataLabels() as $key => $label) {
            $prevVal = isset($prevRewindData[$key]) && $prevRewindData[$key] !== '' ? (string) $prevRewindData[$key] : null;
            $nextVal = isset($nextRewindData[$key]) && $nextRewindData[$key] !== '' ? (string) $nextRewindData[$key] : null;
            if ($prevVal !== $nextVal) {
                $rows[] = [
                    'section' => 'job_card_rewinding',
                    'field_name' => $label,
                    'previous_value' => $prevVal,
                    'updated_value' => $nextVal,
                ];
            }
        }

        if ($rows === []) {
            return;
        }

        $now = now();
        $userId = Auth::id();
        foreach ($rows as $row) {
            MotorChangeHistory::create($row + [
                'motor_id' => $jobCard->motor_id,
                'changed_by' => $userId,
                'changed_at' => $now,
            ]);
        }
    }

    public function verifyRewindingPassword(Request $request, JobCard $jobCard): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!RewindingAccessService::verifyPassword((string) $request->input('password'))) {
            return response()->json([
                'message' => 'Incorrect password for Rewinding Specifications.',
            ], 422);
        }

        $token = RewindingAccessService::unlock($request, $jobCard);

        return response()->json($this->rewindingPayload($jobCard, $token));
    }

    public function rewindingShow(Request $request, JobCard $jobCard): JsonResponse
    {
        if (!RewindingAccessService::isUnlocked($request, $jobCard)) {
            return response()->json([
                'message' => 'Password verification required to access Rewinding Specifications.',
            ], 403);
        }

        return response()->json($this->rewindingPayload($jobCard));
    }

    public function updateRewinding(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        if (!RewindingAccessService::isUnlocked($request, $jobCard)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Password verification required to update Rewinding Specifications.',
                ], 403);
            }

            return redirect()->route('job-cards.show', $jobCard->id)
                ->withErrors(['rewinding_password' => 'Password verification required to update Rewinding Specifications.']);
        }

        $data = $request->validate([
            'winding_details' => ['nullable', 'string'],
            'rewinding_data' => ['nullable', 'array'],
            'rewinding_data.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousChecklist = is_array($jobCard->section_checklist) ? $jobCard->section_checklist : [];
        $motorTypes = MotorChecklistConfig::motorTypes();

        $allowedKeys = array_keys(self::rewindingDataLabels());
        $submittedData = is_array($data['rewinding_data'] ?? null) ? $data['rewinding_data'] : [];
        $normalizedRewindData = [];
        foreach ($allowedKeys as $key) {
            $val = isset($submittedData[$key]) ? trim((string) $submittedData[$key]) : '';
            if ($val !== '') {
                $normalizedRewindData[$key] = $val;
            }
        }
        $data['rewinding_data'] = $normalizedRewindData;

        $beforeState = $jobCard->toArray();
        $oldValues = $jobCard->only(array_keys($data));
        $jobCard->update($data);
        $this->recordJobCardWorkHistory($jobCard, $beforeState, $previousChecklist, $motorTypes);

        // Sync explicit Rewinding Process Stage selections immediately
        $rwStageMap = [
            'stage_stripping' => 'Pre Rewinding Process',
            'stage_coil_winding' => 'Coil Winding & Insertion',
            'stage_connection_lacing' => 'Connection & Lacing',
        ];
        $rdSaved = is_array($jobCard->rewinding_data) ? $jobCard->rewinding_data : [];
        $now = now();
        foreach ($rwStageMap as $sKey => $sName) {
            $sVal = $rdSaved[$sKey] ?? null;
            if (!in_array($sVal, ['in_progress', 'completed'], true)) {
                continue;
            }
            $proc = Process::where('name', $sName)->first();
            if ($proc) {
                ProcessActivity::updateOrCreate(
                    ['job_card_id' => $jobCard->id, 'process_id' => $proc->id],
                    [
                        'technician_id' => $jobCard->assigned_technician_id ?? Auth::id(),
                        'status' => $sVal,
                        'is_manual_override' => true,
                        'started_at' => $now,
                        'completed_at' => $sVal === 'completed' ? $now : null,
                        'remarks' => 'Updated from Rewinding Specifications',
                        'created_by' => Auth::id(),
                    ]
                );
            }
        }

        RepairWorkDetailsConfig::syncProcessActivities($jobCard);

        AuditService::log(
            action: 'job_card_rewinding_update',
            module: 'job_cards',
            recordType: JobCard::class,
            recordId: $jobCard->id,
            oldValues: $oldValues,
            newValues: $jobCard->only(array_keys($data))
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Rewinding Specifications updated successfully.',
                'rewinding' => $this->rewindingPayload($jobCard->fresh()),
            ]);
        }

        return redirect()->route('job-cards.show', ['jobCard' => $jobCard->id, 'tab' => 'rewinding'])
            ->with('success', "Rewinding Specifications for {$jobCard->job_id} updated successfully.");
    }

    public function rewindingPdf(Request $request, JobCard $jobCard): Response
    {
        if (!RewindingAccessService::isUnlocked($request, $jobCard)) {
            abort(403, 'Password verification required to download Rewinding Specifications PDF.');
        }

        $jobCard->load(['motor.customer']);
        $motorTypes = MotorChecklistConfig::motorTypes();
        $selectedMotorType = $jobCard->motor_type ?: 'squirrel_cage';

        $pdf = Pdf::loadView('job_cards.rewinding_pdf', compact('jobCard', 'motorTypes', 'selectedMotorType'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("rewinding_{$jobCard->job_id}.pdf");
    }

    public function lockRewinding(Request $request, JobCard $jobCard): JsonResponse|RedirectResponse
    {
        RewindingAccessService::lock($request, $jobCard);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Rewinding Specifications locked.']);
        }

        return redirect()->route('job-cards.show', $jobCard->id)
            ->with('success', 'Rewinding Specifications locked.');
    }

    public function changeRewindingPassword(Request $request): JsonResponse
    {
        if (!RewindingAccessService::canChangePassword(Auth::user())) {
            return response()->json([
                'message' => 'You are not authorized to change the Rewinding Specifications password.',
            ], 403);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (!RewindingAccessService::verifyPassword($validated['current_password'])) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors' => ['current_password' => ['Current password is incorrect.']],
            ], 422);
        }

        RewindingAccessService::changePassword($validated['new_password'], Auth::id());

        AuditService::log(
            action: 'rewinding_password_changed',
            module: 'job_cards',
            recordType: JobCard::class,
            recordId: 0,
            newValues: ['changed_by' => Auth::id()]
        );

        return response()->json([
            'message' => 'Rewinding Specifications password updated successfully.',
        ]);
    }

    private function rewindingPayload(JobCard $jobCard, ?string $token = null): array
    {
        $jobCard->loadMissing(['motor.customer', 'processActivities.process']);
        $motorType = $jobCard->motor_type ?? 'squirrel_cage';

        $html = view('job_cards.partials.rewinding-tab-content', [
            'jobCard' => $jobCard,
            'motorTypes' => MotorChecklistConfig::motorTypes(),
            'selectedMotorType' => $motorType,
            'canChangeRewindingPassword' => RewindingAccessService::canChangePassword(Auth::user()),
        ])->render();

        $payload = [
            'unlocked' => true,
            'motor_type' => $motorType,
            'winding_details' => $jobCard->winding_details,
            'rewinding_data' => is_array($jobCard->rewinding_data) ? $jobCard->rewinding_data : [],
            'html' => $html,
        ];

        if ($token !== null) {
            $payload['rewinding_token'] = $token;
        }

        return $payload;
    }

    private function vendorWorkPriceKey(string $category, string $description): string
    {
        $normalize = static fn (string $value): string => strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));

        return $normalize($category) . '|' . $normalize($description);
    }

    public static function rewindingDataLabels(): array
    {
        return [
            'company_name' => 'Company Name',
            'gp_date' => 'Motor GP Date',
            'ch_date' => 'Motor CH Date',
            'job_no' => 'Job No',
            'gp_no' => 'Motor GP No',
            'ch_no' => 'Motor CH No',
            'dept' => 'Dept',
            'make' => 'Make',
            'sr_no' => 'Sr. No',
            'insp_by' => 'Insp By',
            'kw_hp' => 'kW / HP',
            'frame' => 'Frame',
            'winder' => 'Winder',
            'rpm' => 'RPM',
            'type' => 'Type',
            'wind_dt' => 'Wind Dt',
            'came_old_scrap_weight' => 'Motor Came · Old Scrap Weight',
            'came_connection' => 'Motor Came · Connection',
            'came_slot_pitch' => 'Motor Came · Slot Pitch',
            'came_turns' => 'Motor Came · Turns',
            'came_gauge_size' => 'Motor Came · Gauge Size',
            'came_winding' => 'Motor Came · Winding',
            'came_jumper' => 'Motor Came · Jumper',
            'came_no_of_coil_set' => 'Motor Came · No of Coil Set',
            'rewind_total_coil_wt' => 'Motor Rewinding · Total Coil Wt',
            'rewind_one_coil_wt' => 'Motor Rewinding · One Coil Wt',
            'rewind_connection' => 'Motor Rewinding · Connection',
            'rewind_slot_pitch' => 'Motor Rewinding · Slot Pitch',
            'rewind_turns' => 'Motor Rewinding · Turns',
            'rewind_gauge_size' => 'Motor Rewinding · Gauge Size',
            'rewind_winding' => 'Motor Rewinding · Winding',
            'rewind_jumper' => 'Motor Rewinding · Jumper',
            'rewind_no_of_coil_set' => 'Motor Rewinding · No of Coil Set',
            'stator_length' => 'Stator Length',
            'stator_dia' => 'Stator Dia',
            'rotor_length' => 'Rotor Length',
            'rotor_dia' => 'Rotor Dia',
            'farma' => 'Farma',
            'slot_size' => 'Slot Size',
            'de_bearing' => 'DE Bearing',
            'nde_bearing' => 'NDE Bearing',
            'amp_r_star' => 'Amp R · Star',
            'amp_r_delta' => 'Amp R · Delta',
            'amp_y_star' => 'Amp Y · Star',
            'amp_y_delta' => 'Amp Y · Delta',
            'amp_b_star' => 'Amp B · Star',
            'amp_b_delta' => 'Amp B · Delta',
            'notes' => 'Rewinding Sheet Notes',
            'stage_stripping' => 'Stage · Pre Rewinding Process',
            'stage_coil_winding' => 'Stage · Coil Winding & Insertion',
            'stage_connection_lacing' => 'Stage · Connection & Lacing',
        ];
    }
}

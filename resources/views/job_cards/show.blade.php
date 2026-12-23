@extends('layout.app')

@section('title', 'Job Card ' . $jobCard->job_id)

@push('styles')
<style>
    .jc-motor-type-wrap .select2-hidden-accessible {
        display: none !important;
    }
    .jc-motor-type-wrap .select2-container {
        width: 100% !important;
    }
    .jc-motor-type-wrap .select2-container--default .select2-selection--single {
        height: 42px;
        border: 1px solid var(--surface-border, #cbd5e1);
        border-radius: 8px;
        display: flex;
        align-items: center;
        padding: 0 32px 0 12px;
        background: #fff;
    }
    .jc-motor-type-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding: 0;
        line-height: 40px;
        color: var(--text-primary, #0f172a);
        font-size: 0.9rem;
        font-weight: 500;
    }
    .jc-motor-type-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
        right: 8px;
    }
    .jc-work-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 768px) {
        .jc-work-grid {
            grid-template-columns: 1fr;
        }
    }
    .rewinding-sheet-table {
        width: 100%;
        border-collapse: collapse;
        border: 1.5px solid #334155;
        font-size: 0.8rem;
    }
    .rewinding-sheet-table th,
    .rewinding-sheet-table td {
        border: 1px solid #64748b;
        padding: 4px 6px;
        vertical-align: middle;
    }
    .rewinding-sheet-table th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }
    .rewinding-sheet-table td input {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        font-size: 0.82rem;
        padding: 2px 4px;
        color: #0f172a;
    }
    .rewinding-sheet-table td input:focus {
        background: #fffbeb;
    }
</style>
@endpush

@section('content')
<!-- Print-Only Company Header (hidden on screen, shown in print) -->
<div class="print-header">
    <div>
        <div class="print-company-name">Kranti Engineers</div>
        <div class="print-company-sub">Motor Repair & Workshop Inventory ERP</div>
    </div>
    <div>
        <div class="print-doc-title">JOB CARD</div>
        <div class="print-doc-date">Printed: {{ now()->format('d/m/Y, h:i A') }}</div>
    </div>
</div>

<div class="page-header" style="margin-bottom: 1.5rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <h1 class="page-title" style="margin-bottom: 0;">{{ $jobCard->job_id }}</h1>
            @php
                $statusColors = [
                    'open' => '#2563eb',
                    'in_progress' => '#d97706',
                    'completed' => '#059669',
                    'closed' => '#475569',
                    'cancelled' => '#dc2626',
                ];
                $currentColor = $statusColors[$jobCard->status] ?? '#475569';
            @endphp
            <span style="background: {{ $currentColor }}15; color: {{ $currentColor }}; border: 1px solid {{ $currentColor }}40; font-weight: 700; padding: 4px 12px; border-radius: 9999px; font-size: 0.8rem; text-transform: uppercase;">
                {{ str_replace('_', ' ', $jobCard->status) }}
            </span>
            <span style="background: #f1f5f9; color: #334155; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem;">
                Motor Stage: <strong>{{ $jobCard->motor?->status ?? 'UNKNOWN' }}</strong>
            </span>
        </div>
        <p class="page-subtitle" style="margin-top: 4px;">
            Motor ID: <a href="{{ url('/motors/' . ($jobCard->motor_id ?? '')) }}" style="font-weight: 700; color: inherit;">{{ $jobCard->motor?->motor_id }}</a>
            &bull; Barcode: <code style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px;">{{ $jobCard->motor?->barcode }}</code>
            &bull; Customer: <strong>{{ $jobCard->motor?->customer?->name }}</strong>
        </p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ url('/motors/' . $jobCard->motor_id) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Motor History
        </a>
        <a href="{{ route('job-cards.print', $jobCard->id) }}" target="_blank" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-print"></i> Print Job Card
        </a>
        <a href="{{ route('job-cards.pdf', $jobCard) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-file-pdf"></i> Download FIR PDF
        </a>
        {{-- @if(auth()->user()->hasPermission('quotations.manage') && $jobCard->motor)
        <a href="{{ route('quotations.create', ['motor_id' => $jobCard->motor_id]) }}" class="btn-erp btn-erp-secondary">Quotation</a>
        @endif --}}
        @if(auth()->user()->hasPermission('invoices.manage') && $jobCard->motor)
        <a href="{{ route('invoices.create', ['motor_id' => $jobCard->motor_id]) }}" class="btn-erp btn-erp-secondary">Invoice</a>
        @endif
        @if($jobCard->motor && $jobCard->testRecords->isNotEmpty())
        <a href="{{ route('testing.certificate', $jobCard->motor) }}" target="_blank" class="btn-erp btn-erp-secondary">Certificate</a>
        @endif
        @php
            $canCancel = in_array(Auth::user()?->role?->name ?? 'admin', ['admin', 'supervisor']);
        @endphp
        @if($canCancel && $jobCard->status !== 'cancelled' && $jobCard->status !== 'closed')
            <button type="button" class="btn-erp btn-erp-danger" onclick="document.getElementById('cancelModal').style.display='flex'">
                <i class="fa-solid fa-ban"></i> Cancel Job Card
            </button>
        @endif
    </div>
</div>

@if(session('success'))
<div style="background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px;">
    <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
</div>
@endif

@if(session('warning'))
<div style="background: #fffbeb; border-left: 4px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px;">
    <i class="fa-solid fa-triangle-exclamation"></i> {{ session('warning') }}
</div>
@endif

@if($jobCard->status === 'cancelled')
<div class="erp-card" style="border-left: 5px solid #dc2626; background: #fff5f5; margin-bottom: 20px;">
    <h3 style="color: #dc2626; margin-bottom: 6px;"><i class="fa-solid fa-circle-xmark"></i> Job Card Cancelled</h3>
    <p style="margin: 0; color: #7f1d1d;"><strong>Reason:</strong> {{ $jobCard->cancellationReason?->description ?? 'N/A' }}</p>
    <p style="margin: 4px 0 0; color: #7f1d1d;"><strong>Remarks:</strong> {{ $jobCard->cancellation_remarks }}</p>
</div>
@endif

<!-- Motor Technical Summary Card -->
<div class="erp-card" style="margin-bottom: 24px; background: linear-gradient(to right, #f8fafc, #ffffff); border: 1px solid #e2e8f0;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; font-size: 0.9rem;">
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Make / Model</span>
            <div style="font-weight: 700;">{{ $jobCard->motor?->make }} {{ $jobCard->motor?->model }}</div>
        </div>
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Power Rating</span>
            <div style="font-weight: 700;">
                {{ $jobCard->motor?->rating_hp ? $jobCard->motor->rating_hp . ' HP' : '' }}
                {{ $jobCard->motor?->rating_kw ? '(' . $jobCard->motor->rating_kw . ' kW)' : '' }}
            </div>
        </div>
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">RPM / Voltage / Current</span>
            <div style="font-weight: 700;">
                {{ $jobCard->motor?->rpm ?? '—' }} RPM &bull; {{ $jobCard->motor?->voltage ?? '—' }}V &bull; {{ $jobCard->motor?->current_rating ?? '—' }}A
            </div>
        </div>
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Frame Size / Customer Sr</span>
            <div style="font-weight: 700;">
                {{ $jobCard->motor?->frame_size ?? '—' }} &bull; {{ $jobCard->motor?->customer_serial_no ?? '—' }}
            </div>
        </div>
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Current Bay / Location</span>
            <div style="font-weight: 700; color: #0284c7;">
                <i class="fa-solid fa-location-dot"></i> {{ $jobCard->motor?->location?->name ?? 'Unassigned' }}
            </div>
        </div>
        <div>
            <span style="color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Inward Date</span>
            <div style="font-weight: 700;">
                {{ $jobCard->motor?->received_date?->format('d/m/Y, h:i A') }}
            </div>
        </div>
    </div>
</div>

@php
    $requestedTab = request('tab');
    $activeTab = match ($requestedTab) {
        'rewinding' => $isRewindingUnlocked ? 'rewinding' : 'work-details',
        'process-activity', 'materials', 'testing', 'inspection' => $requestedTab,
        default => 'work-details',
    };
@endphp

<!-- Tabs Navigation (hidden in print) -->
<div class="no-print" style="display: flex; gap: 8px; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; overflow-x: auto;">
    <button class="jc-tab-btn {{ $activeTab === 'work-details' ? 'active' : '' }}" onclick="switchJcTab('work-details', this)">
        <i class="fa-solid fa-clipboard-list"></i> Repair & Work Details
    </button>
    <button class="jc-tab-btn {{ $activeTab === 'rewinding' ? 'active' : '' }}" id="jc-tab-btn-rewinding" onclick="openRewindingTab(this)">
        <i class="fa-solid fa-circle-notch"></i> Rewinding Specifications
        @if(!$isRewindingUnlocked)
            <i class="fa-solid fa-lock" id="jc-rewinding-lock-icon" style="font-size: 0.75rem; color: #ea580c; margin-left: 4px;"></i>
        @endif
    </button>
    <button class="jc-tab-btn {{ $activeTab === 'process-activity' ? 'active' : '' }}" onclick="switchJcTab('process-activity', this)">
        <i class="fa-solid fa-diagram-project"></i> Process Activities ({{ $jobCard->processActivities->count() }})
    </button>
    <button class="jc-tab-btn {{ $activeTab === 'materials' ? 'active' : '' }}" onclick="switchJcTab('materials', this)">
        <i class="fa-solid fa-boxes-stacked"></i> Materials & Consumption ({{ count($consumptionRows) }})
    </button>
    <button class="jc-tab-btn {{ $activeTab === 'testing' ? 'active' : '' }}" onclick="switchJcTab('testing', this)">
        <i class="fa-solid fa-microscope"></i> Testing Records ({{ $jobCard->testRecords->count() }})
    </button>
    <button class="jc-tab-btn {{ $activeTab === 'inspection' ? 'active' : '' }}" onclick="switchJcTab('inspection', this)">
        <i class="fa-solid fa-clipboard-check"></i> Final Inspection & Sign-off
    </button>
</div>

<!-- Tab 1: Repair & Work Details -->
<div class="print-section-title"><i class="fa-solid fa-clipboard-list"></i> Repair & Work Details</div>
<div id="tab-work-details" class="jc-tab-content {{ $activeTab === 'work-details' ? 'active' : '' }}">
    <div class="erp-card">
        <form method="POST" action="{{ url('/job-cards/' . $jobCard->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @php
                $selectedMotorType = old('motor_type', $jobCard->motor_type ?? 'squirrel_cage');
                $savedChecklist = old('section_checklist', is_array($jobCard->section_checklist) ? $jobCard->section_checklist : []);
            @endphp
            @include('job_cards.partials.repair-work-details')

            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 16px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <label style="font-weight: 600; font-size: 0.85rem;">Job Card Status:</label>
                    <select name="status" class="form-control-erp" style="width: 160px;">
                        <option value="open" {{ $jobCard->status === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="in_progress" {{ $jobCard->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ $jobCard->status === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="closed" {{ $jobCard->status === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <button type="submit" class="btn-erp btn-erp-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save Job Card Details
                </button>
            </div>
        </form>
    </div>

    @php
        $protectedRewindingFields = array_merge(
            ['Winding Data & Specs'],
            array_values(\App\Http\Controllers\JobCardController::rewindingDataLabels())
        );
        $workHistories = ($jobCard->motor?->changeHistories ?? collect())
            ->filter(function ($h) use ($isRewindingUnlocked, $protectedRewindingFields) {
                if (!str_starts_with((string) $h->section, 'job_card_')) {
                    return false;
                }
                if (!$isRewindingUnlocked && in_array($h->field_name, $protectedRewindingFields, true)) {
                    return false;
                }
                return true;
            })
            ->values();
    @endphp
    @if($workHistories->isNotEmpty())
    <div class="erp-card" style="margin-top: 18px;">
        <h3 style="font-size: 1rem; margin-bottom: 12px; color: #1e293b;">
            <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i> Repair &amp; Checklist Change History
        </h3>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Date / Time</th>
                        <th>Section</th>
                        <th>Item / Field</th>
                        <th>Previous</th>
                        <th>Updated</th>
                        <th>Changed By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($workHistories as $h)
                        <tr>
                            <td class="mono" style="font-size: 0.8rem;">{{ $h->changed_at?->format('d/m/Y, H:i') }}</td>
                            <td style="font-size: 0.8rem;">{{ ucwords(str_replace(['job_card_', '_'], ['', ' '], (string) $h->section)) }}</td>
                            <td style="font-weight: 600;">{{ $h->field_name }}</td>
                            <td style="color: #64748b;">{{ $h->previous_value ?? '—' }}</td>
                            <td style="font-weight: 600; color: #0f172a;">{{ $h->updated_value ?? '—' }}</td>
                            <td style="font-size: 0.82rem;">{{ $h->changedBy?->name ?? 'System' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<!-- Tab 2: Rewinding Specifications (Password Protected) -->
<div class="print-section-title"><i class="fa-solid fa-circle-notch"></i> Rewinding Specifications</div>
<div id="tab-rewinding-specs" class="jc-tab-content {{ $activeTab === 'rewinding' ? 'active' : '' }}">
    @if($isRewindingUnlocked)
        @include('job_cards.partials.rewinding-tab-content', [
            'jobCard' => $jobCard,
            'motorTypes' => $motorTypes,
            'selectedMotorType' => $selectedMotorType,
            'canChangeRewindingPassword' => $canChangeRewindingPassword,
        ])
    @else
        @include('job_cards.partials.rewinding-locked-card')
    @endif
</div>

<!-- Tab 3: Process Activities Tracker -->
<div class="print-section-title"><i class="fa-solid fa-diagram-project"></i> Process Activities</div>
<div id="tab-process-activity" class="jc-tab-content {{ $activeTab === 'process-activity' ? 'active' : '' }}">
    @php
        $rr = is_array($jobCard->repair_report_data) ? $jobCard->repair_report_data : [];
        $syncScopes = (array) ($rr['motor_details']['job_scope'] ?? []);
        $syncAction = $rr['approval']['recommended_action'] ?? null;
        $syncDisposition = $rr['approval']['overall_disposition'] ?? null;
        $syncBalancing = $rr['rotor_balancing']['balancing_required'] ?? null;
        $orderedActivities = $jobCard->processActivities->sortBy(fn ($a) => $a->process?->sequence_order ?? 999)->values();
        $activeCount = $orderedActivities->where('status', '!=', 'skipped')->count();
        $completedCount = $orderedActivities->where('status', 'completed')->count();
        $progressPct = $activeCount > 0 ? round(($completedCount / $activeCount) * 100) : 0;
    @endphp
    <div class="erp-card">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
            <div>
                <h3 style="margin-bottom: 4px;">Workshop Process Stage Activities</h3>
                <p style="color: #64748b; font-size: 0.85rem; margin: 0;">Automatically synchronized with Repair &amp; Work Details (Job Scope, Balancing, Disposition)</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <form method="POST" action="{{ route('job-cards.sync-stages', $jobCard->id) }}" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn-erp btn-erp-secondary">
                        <i class="fa-solid fa-arrows-rotate"></i> Sync Stages from Work Details
                    </button>
                </form>
                <button class="btn-erp btn-erp-primary" onclick="document.getElementById('addActivityModal').style.display='flex'">
                    <i class="fa-solid fa-plus"></i> Log Process Stage
                </button>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 0.82rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 14px;">
                <span><strong>Job Scope:</strong> {{ !empty($syncScopes) ? implode(', ', array_map(fn($s) => \App\Services\RepairWorkDetailsConfig::jobScopeOptions()[$s] ?? $s, $syncScopes)) : 'Not set' }}</span>
                <span><strong>Recommended Action:</strong> {{ $syncAction ?: 'Not set' }}</span>
                <span><strong>Dynamic Balancing:</strong> {{ $syncBalancing ?: 'Not set' }}</span>
                <span><strong>Disposition:</strong> {{ $syncDisposition ?: 'Not set' }}</span>
            </div>
            <div style="min-width: 180px; text-align: right;">
                <strong>Progress: {{ $completedCount }} / {{ $activeCount }} ({{ $progressPct }}%)</strong>
                <div style="height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 4px;">
                    <div style="height: 100%; width: {{ $progressPct }}%; background: #16a34a;"></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Process Stage</th>
                        <th>Status</th>
                        <th>Technician</th>
                        <th>Assign</th>
                        <th>Started At</th>
                        <th>Completed At</th>
                        <th>Remarks</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orderedActivities as $activity)
                    <tr>
                        <td class="mono" style="color: #64748b;">{{ $activity->process?->sequence_order ?? '—' }}</td>
                        <td>
                            <strong>{{ $activity->process?->name }}</strong>
                        </td>
                        <td>
                            @php
                                $actStatus = [
                                    'pending' => 'badge-secondary',
                                    'in_progress' => 'badge-warning',
                                    'completed' => 'badge-success',
                                    'skipped' => 'badge-info',
                                ];
                            @endphp
                            <span class="badge {{ $actStatus[$activity->status] ?? 'badge-secondary' }}" style="padding: 4px 8px; border-radius: 4px; text-transform: uppercase; font-size: 0.75rem;">
                                {{ str_replace('_', ' ', $activity->status) }}
                            </span>
                            @if($activity->is_manual_override)
                                <span style="font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 2px 5px; border-radius: 4px; margin-left: 4px; font-weight: 600;">Manual</span>
                            @else
                                <span style="font-size: 0.68rem; color: #0369a1; background: #e0f2fe; padding: 2px 5px; border-radius: 4px; margin-left: 4px; font-weight: 600;">Auto</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $activity->technician?->name ?? 'Unassigned' }}</strong>
                        </td>
                        <td style="min-width: 190px;">
                            @php
                                $assignedIds = collect($activity->assigned_user_ids ?? [])->map(fn ($id) => (int) $id)->values()->all();
                                $assignedNames = $technicians->whereIn('id', $assignedIds)->pluck('name')->values()->all();
                            @endphp
                            <div class="pa-assign-wrap" data-process-id="{{ $activity->process_id }}" data-assigned='@json($assignedIds)'>
                                <button type="button" class="pa-assign-btn" onclick="togglePaAssignDropdown(this, event)">
                                    <span class="pa-assign-pills">
                                        @if(!empty($assignedNames))
                                            @foreach($assignedNames as $aName)
                                                <span class="pa-assign-pill">{{ $aName }}</span>
                                            @endforeach
                                        @else
                                            <span class="pa-assign-placeholder">Assign users...</span>
                                        @endif
                                    </span>
                                    <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem; color: #64748b; flex-shrink: 0;"></i>
                                </button>
                                <div class="pa-assign-menu" style="display: none;">
                                    <input type="text" class="pa-assign-search" placeholder="Search staff..." oninput="filterPaAssignOptions(this)">
                                    <div class="pa-assign-options"></div>
                                </div>
                                <div class="pa-assign-status" style="display: none;"></div>
                            </div>
                        </td>
                        <td>
                            {{ $activity->started_at ? $activity->started_at->format('d/m/Y, h:i A') : '—' }}
                        </td>
                        <td>
                            {{ $activity->completed_at ? $activity->completed_at->format('d/m/Y, h:i A') : '—' }}
                        </td>
                        <td>
                            {{ $activity->remarks ?? '—' }}
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            @if($activity->status === 'pending')
                                <form method="POST" action="{{ url('/job-cards/' . $jobCard->id . '/activity') }}" style="display: inline;">
                                    @csrf
                                    <input type="hidden" name="process_id" value="{{ $activity->process_id }}">
                                    <input type="hidden" name="status" value="in_progress">
                                    <button type="submit" class="btn-erp btn-erp-secondary" style="padding: 4px 8px; font-size: 0.78rem;">Start</button>
                                </form>
                            @endif
                            @if(in_array($activity->status, ['pending', 'in_progress']))
                                <form method="POST" action="{{ url('/job-cards/' . $jobCard->id . '/activity') }}" style="display: inline;">
                                    @csrf
                                    <input type="hidden" name="process_id" value="{{ $activity->process_id }}">
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="btn-erp btn-erp-primary" style="padding: 4px 8px; font-size: 0.78rem;">Complete</button>
                                </form>
                            @endif
                            <button type="button" class="btn-erp btn-erp-secondary" style="padding: 4px 8px; font-size: 0.78rem;"
                                onclick="openEditActivityModal({{ json_encode($activity) }})">
                                <i class="fa-solid fa-pen"></i> Update
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 30px; color: #64748b;">
                            No process activities logged yet. Save Repair &amp; Work Details or click "Sync Stages from Work Details" to generate the stage pipeline.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab 3: Materials & Net Consumption -->
<div class="print-section-title"><i class="fa-solid fa-boxes-stacked"></i> Materials & Net Consumption</div>
<div id="tab-materials" class="jc-tab-content">
    <div class="erp-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="margin-bottom: 4px;">Material Net Consumption</h3>
                <p style="color: #64748b; font-size: 0.85rem; margin: 0;">Net Consumed = Issued Quantity &minus; Returned Quantity</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ url('/materials/issue') }}?motor_id={{ $jobCard->motor_id }}" class="btn-erp btn-erp-primary">
                    <i class="fa-solid fa-plus"></i> Issue Material
                </a>
                <a href="{{ url('/materials/return') }}?motor_id={{ $jobCard->motor_id }}" class="btn-erp btn-erp-secondary">
                    <i class="fa-solid fa-rotate-left"></i> Return Unused
                </a>
            </div>
        </div>

        <div class="table-responsive" style="margin-bottom: 24px;">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Material Name</th>
                        <th>SWG / Gauge</th>
                        <th>Lot Number</th>
                        <th style="text-align: right;">Issued Qty</th>
                        <th style="text-align: right;">Returned Qty</th>
                        <th style="text-align: right;">Net Consumed</th>
                        <th>Unit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($consumptionRows as $row)
                    <tr>
                        <td><strong>{{ $row['material'] }}</strong></td>
                        <td>{{ $row['swg'] ?? '—' }}</td>
                        <td><code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">{{ $row['lot'] }}</code></td>
                        <td style="text-align: right; font-weight: 600; color: #0284c7;">{{ number_format($row['issued'], 3) }}</td>
                        <td style="text-align: right; font-weight: 600; color: #10b981;">{{ number_format($row['returned'], 3) }}</td>
                        <td style="text-align: right; font-weight: 700; color: #1e293b; font-size: 1.05rem;">
                            {{ number_format($row['consumed'], 3) }}
                        </td>
                        <td>{{ $row['unit'] }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">
                            No materials issued to this motor yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Raw Stock Transactions History for this Motor -->
        <h4 style="font-size: 0.95rem; margin-bottom: 12px; color: #475569;">Transaction Ledger</h4>
        <div class="table-responsive">
            <table class="erp-table" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th>Txn ID</th>
                        <th>Type</th>
                        <th>Material / Lot</th>
                        <th>Quantity</th>
                        <th>Date & Performer</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobCard->stockTransactions as $st)
                    <tr>
                        <td><code>{{ $st->transaction_id }}</code></td>
                        <td>
                            <span class="badge {{ $st->type === 'issue' ? 'badge-primary' : 'badge-success' }}" style="padding: 2px 6px; text-transform: uppercase;">
                                {{ $st->type }}
                            </span>
                        </td>
                        <td>
                            {{ $st->material?->name }} (Lot: {{ $st->lot?->lot_number }})
                        </td>
                        <td style="font-weight: 600;">
                            {{ $st->type === 'issue' ? '-' : '+' }}{{ number_format($st->quantity, 3) }} {{ $st->material?->unit }}
                        </td>
                        <td>
                            {{ $st->transaction_date?->format('d/m/Y h:i A') }} by {{ $st->performer?->name }}
                        </td>
                        <td>{{ $st->remarks }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b;">No stock movements recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab 4: Testing Records -->
<div class="print-section-title"><i class="fa-solid fa-microscope"></i> Testing Records</div>
<div id="tab-testing" class="jc-tab-content">
    <div class="erp-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="margin-bottom: 4px;">Electrical & Mechanical Quality Testing</h3>
                <p style="color: #64748b; font-size: 0.85rem; margin: 0;">Comprehensive test bay metrics before supervisor inspection & dispatch</p>
            </div>
            <a href="{{ url('/testing') }}?motor_id={{ $jobCard->motor_id }}" class="btn-erp btn-erp-primary">
                <i class="fa-solid fa-bolt"></i> Conduct Test in Testing Bay
            </a>
        </div>

        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Test Date</th>
                        <th>Result</th>
                        <th>Insulation Res.</th>
                        <th>Winding Res.</th>
                        <th>No Load Current</th>
                        <th>RPM / Vib.</th>
                        <th>Tester</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobCard->testRecords as $test)
                    <tr>
                        <td>{{ $test->tested_at?->format('d/m/Y, h:i A') }}</td>
                        <td>
                            @php
                                $resClass = $test->result === 'pass' ? 'badge-success' : 'badge-danger';
                            @endphp
                            <span class="badge {{ $resClass }}" style="padding: 4px 8px; text-transform: uppercase; font-weight: 700;">
                                {{ $test->result }}
                            </span>
                        </td>
                        <td>{{ $test->insulation_resistance ?? '—' }}</td>
                        <td>{{ $test->winding_resistance ?? '—' }}</td>
                        <td>{{ $test->no_load_current ?? '—' }}</td>
                        <td>{{ $test->rpm ?? '—' }} / {{ $test->vibration ?? '—' }}</td>
                        <td>{{ $test->tester?->name }}</td>
                        <td>{{ $test->remarks ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: #64748b;">
                            No test records logged for this motor.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab 5: Final Inspection Sign-off -->
<div class="print-section-title"><i class="fa-solid fa-clipboard-check"></i> Final Inspection & Sign-off</div>
<div id="tab-inspection" class="jc-tab-content">
    <div class="erp-card">
        <h3 style="margin-bottom: 4px;">Supervisor Final Inspection & Quality Sign-Off</h3>
        <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 20px;">
            Final approval releases the motor to Finished Stock / Ready for Dispatch. If rejected, motor moves to REWORK.
        </p>

        @if($jobCard->final_inspection_by)
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <strong style="color: #0f172a; font-size: 1rem;">
                    <i class="fa-solid fa-stamp" style="color: #10b981;"></i> Inspected by: {{ $jobCard->finalInspector?->name }}
                </strong>
                <span style="color: #64748b; font-size: 0.85rem;">{{ $jobCard->final_inspection_date?->format('d/m/Y, h:i A') }}</span>
            </div>
            <p style="margin: 0; color: #334155;"><strong>Remarks:</strong> {{ $jobCard->final_inspection_remarks }}</p>
        </div>
        @endif

        @php
            $canInspect = in_array(Auth::user()?->role?->name ?? 'admin', ['admin', 'supervisor']);
        @endphp
        @if($canInspect)
        <form method="POST" action="{{ url('/job-cards/' . $jobCard->id . '/final-inspection') }}">
            @csrf
            <div style="margin-bottom: 16px;">
                <label class="form-label" style="font-weight: 600;">Warranty days if approved</label>
                <input type="number" min="0" name="warranty_days" class="form-control-erp" value="{{ old('warranty_days', $jobCard->warranty_days ?? config('erp.default_warranty_days')) }}">
            </div>
            <div style="margin-bottom: 16px;">
                <label class="form-label" style="font-weight: 600;">Supervisor Inspection Remarks</label>
                <textarea name="final_inspection_remarks" class="form-control-erp" rows="4" required placeholder="Verify physical assembly, terminal box, balancing, paint, and test certificates...">{{ old('final_inspection_remarks', $jobCard->final_inspection_remarks) }}</textarea>
            </div>

            <div style="display: flex; gap: 12px; align-items: center;">
                <button type="submit" name="decision" value="approved" class="btn-erp btn-erp-primary" style="background: #059669;">
                    <i class="fa-solid fa-check-double"></i> Approve & Mark Completed (Finished Stock)
                </button>
                <button type="submit" name="decision" value="rework" class="btn-erp btn-erp-danger">
                    <i class="fa-solid fa-rotate-left"></i> Reject & Send to Rework
                </button>
            </div>
        </form>
        @else
        <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; color: #64748b; font-size: 0.88rem;">
            <i class="fa-solid fa-lock" style="color: #94a3b8; margin-right: 6px;"></i>
            Final inspection approval is reserved for <strong>Supervisors</strong> and <strong>Admins</strong>.
        </div>
        @endif
    </div>
</div>

<!-- Modal: Cancel Job Card -->
<div id="cancelModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 12px; width: 100%; max-width: 480px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
        <h3 style="color: #dc2626; margin-bottom: 8px;"><i class="fa-solid fa-triangle-exclamation"></i> Cancel Job Card</h3>
        <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 16px;">
            Cancelling this Job Card will also update the Motor status to CANCELLED. A valid cancellation reason code is required.
        </p>
        <form method="POST" action="{{ url('/job-cards/' . $jobCard->id . '/cancel') }}">
            @csrf
            <div style="margin-bottom: 14px;">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;" for="cancellation_reason_id">Cancellation Reason <span style="color: #dc2626;">*</span></label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="cancellation_reason_id" id="cancellation_reason_id" class="form-control-erp" required>
                            <option value="">-- Select Reason --</option>
                            @foreach($reasons as $reason)
                                <option value="{{ $reason->id }}">{{ $reason->description }} ({{ $reason->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('reasons.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickReasonModal('quick-reason-modal', 'cancellation')" title="Add Reason" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Detailed Remarks <span style="color: #dc2626;">*</span></label>
                <textarea name="cancellation_remarks" class="form-control-erp" rows="3" required placeholder="Explain why repair was cancelled or rejected by customer..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="document.getElementById('cancelModal').style.display='none'">Dismiss</button>
                <button type="submit" class="btn-erp btn-erp-danger">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Log / Update Process Activity -->
<div id="addActivityModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 12px; width: 100%; max-width: 520px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
        <h3 id="activityModalTitle" style="margin-bottom: 12px; color: #1e293b;">Log Process Activity Stage</h3>
        <form id="activityForm" method="POST" action="{{ url('/job-cards/' . $jobCard->id . '/activity') }}">
            @csrf
            <div style="margin-bottom: 14px;">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Process Stage <span style="color: #dc2626;">*</span></label>
                <select id="modal_process_id" name="process_id" class="form-control-erp" required>
                    <option value="">-- Select Stage --</option>
                    @foreach($processes as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Status <span style="color: #dc2626;">*</span></label>
                    <select id="modal_status" name="status" class="form-control-erp" required>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="skipped">Skipped</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Technician</label>
                    <select id="modal_technician_id" name="technician_id" class="form-control-erp">
                        <option value="">-- Assign Technician --</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Started At</label>
                    <input type="datetime-local" id="modal_started_at" name="started_at" class="form-control-erp">
                </div>
                <div>
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Completed At</label>
                    <input type="datetime-local" id="modal_completed_at" name="completed_at" class="form-control-erp">
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Remarks / Observations</label>
                <textarea id="modal_remarks" name="remarks" class="form-control-erp" rows="2" placeholder="Stage remarks..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="document.getElementById('addActivityModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Save Activity</button>
            </div>
        </form>
    </div>
</div>

<style>
.pa-assign-wrap {
    position: relative;
}
.pa-assign-btn {
    width: 100%;
    min-height: 32px;
    padding: 4px 8px;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    cursor: pointer;
    text-align: left;
    font-size: 0.78rem;
}
.pa-assign-btn:hover {
    border-color: #94a3b8;
}
.pa-assign-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    align-items: center;
}
.pa-assign-pill {
    background: #e0f2fe;
    color: #0369a1;
    padding: 1px 6px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 0.72rem;
    white-space: nowrap;
}
.pa-assign-placeholder {
    color: #94a3b8;
    font-size: 0.76rem;
}
.pa-assign-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    min-width: 240px;
    max-width: 290px;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
    z-index: 60;
    padding: 8px;
}
.pa-assign-search {
    width: 100%;
    padding: 5px 8px;
    border: 1px solid #e2e8f0;
    border-radius: 5px;
    font-size: 0.78rem;
    margin-bottom: 6px;
}
.pa-assign-options {
    max-height: 190px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.pa-assign-opt {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 5px 6px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.8rem;
    color: #1e293b;
}
.pa-assign-opt:hover {
    background: #f1f5f9;
}
.pa-assign-status {
    font-size: 0.7rem;
    font-weight: 600;
    margin-top: 2px;
}
.jc-tab-btn {
    padding: 10px 16px;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    transition: all 0.2s;
    white-space: nowrap;
}
.jc-tab-btn:hover {
    color: #1e293b;
}
.jc-tab-btn.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
}
.jc-tab-content {
    display: none;
}
.jc-tab-content.active {
    display: block;
}
</style>

<!-- Print-Only Footer: Signature Lines (hidden on screen) -->
<div class="print-footer">
    <div style="font-size: 9pt; color: #64748b; margin-bottom: 6px;">{{ $jobCard->job_id }} &bull; {{ $jobCard->motor?->motor_id }} &bull; {{ $jobCard->motor?->customer?->name }}</div>
    <div class="signature-grid">
        <div class="signature-box">Technician Signature</div>
        <div class="signature-box">Supervisor Signature</div>
        <div class="signature-box">Customer / Authorized Signature</div>
    </div>
</div>

<script>
function switchJcTab(tabId, btn) {
    if (tabId !== 'rewinding-specs' && isRewindingUnlockedState) {
        lockRewindingTab();
    }

    document.querySelectorAll('.jc-tab-content').forEach(el => {
        el.classList.remove('active');
        el.style.display = 'none';
    });
    document.querySelectorAll('.jc-tab-btn').forEach(el => el.classList.remove('active'));
    
    const target = document.getElementById('tab-' + tabId);
    if (target) {
        target.classList.add('active');
        target.style.display = 'block';
    }
    if (btn) {
        btn.classList.add('active');
    }
}

function printJobCard() {
    // Save original display states of all tab panels
    const tabs = document.querySelectorAll('.jc-tab-content');
    const originalStyles = [];
    tabs.forEach(tab => {
        originalStyles.push(tab.style.display);
        tab.style.display = 'block'; // Show all tabs for printing
    });

    // Trigger browser print
    window.print();

    // Restore original tab visibility after print dialog closes
    tabs.forEach((tab, i) => {
        tab.style.display = originalStyles[i];
    });
}

function openEditActivityModal(activity) {
    document.getElementById('activityModalTitle').textContent = 'Update Process Stage';
    document.getElementById('modal_process_id').value = activity.process_id;
    document.getElementById('modal_status').value = activity.status;
    document.getElementById('modal_technician_id').value = activity.technician_id || '';
    if (activity.started_at) {
        document.getElementById('modal_started_at').value = activity.started_at.substring(0, 16);
    }
    if (activity.completed_at) {
        document.getElementById('modal_completed_at').value = activity.completed_at.substring(0, 16);
    }
    document.getElementById('modal_remarks').value = activity.remarks || '';
    document.getElementById('addActivityModal').style.display = 'flex';
}

// Process Activities: System Users & Workshop Staff API multi-select assignment
let paStaffUsers = @json($technicians->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values());
let paStaffLoaded = false;

async function loadPaStaffUsers() {
    if (paStaffLoaded) return paStaffUsers;
    try {
        const res = await fetch(`{{ route('users.index', ['is_active' => 1, 'all' => 1]) }}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (res.ok) {
            const payload = await res.json();
            const list = Array.isArray(payload) ? payload : (Array.isArray(payload.data) ? payload.data : []);
            if (list.length > 0) {
                paStaffUsers = list.map(u => ({
                    id: Number(u.id),
                    name: u.name,
                    role: u.role?.display_name || ''
                }));
            }
            paStaffLoaded = true;
        }
    } catch (e) {
        // Fallback to server-provided active users list
    }
    return paStaffUsers;
}

function renderPaAssignOptions(wrap) {
    const optionsEl = wrap.querySelector('.pa-assign-options');
    const selectedIds = JSON.parse(wrap.dataset.assigned || '[]').map(Number);
    optionsEl.innerHTML = paStaffUsers.map(u => {
        const checked = selectedIds.includes(Number(u.id)) ? 'checked' : '';
        const roleTag = u.role ? `<span style="color:#64748b;font-size:0.72rem;margin-left:auto;">${u.role}</span>` : '';
        return `<label class="pa-assign-opt" data-name="${u.name.toLowerCase()}">
            <input type="checkbox" value="${u.id}" ${checked} onchange="onPaAssignToggle(this)">
            <span>${u.name}</span>
            ${roleTag}
        </label>`;
    }).join('');
}

function updatePaAssignPills(wrap, ids) {
    const pillsEl = wrap.querySelector('.pa-assign-pills');
    const selected = paStaffUsers.filter(u => ids.includes(Number(u.id)));
    if (selected.length === 0) {
        pillsEl.innerHTML = '<span class="pa-assign-placeholder">Assign users...</span>';
    } else {
        pillsEl.innerHTML = selected.map(u => `<span class="pa-assign-pill">${u.name}</span>`).join('');
    }
}

async function togglePaAssignDropdown(btn, event) {
    event.stopPropagation();
    const wrap = btn.closest('.pa-assign-wrap');
    const menu = wrap.querySelector('.pa-assign-menu');
    const isOpen = menu.style.display === 'block';

    document.querySelectorAll('.pa-assign-menu').forEach(m => {
        m.style.display = 'none';
    });

    if (isOpen) return;

    await loadPaStaffUsers();
    renderPaAssignOptions(wrap);
    menu.style.display = 'block';
    const search = menu.querySelector('.pa-assign-search');
    if (search) {
        search.value = '';
        search.focus();
    }
}

function filterPaAssignOptions(input) {
    const term = input.value.trim().toLowerCase();
    const wrap = input.closest('.pa-assign-wrap');
    wrap.querySelectorAll('.pa-assign-opt').forEach(opt => {
        opt.style.display = !term || opt.dataset.name.includes(term) ? 'flex' : 'none';
    });
}

async function onPaAssignToggle(checkbox) {
    const wrap = checkbox.closest('.pa-assign-wrap');
    const processId = wrap.dataset.processId;
    const statusEl = wrap.querySelector('.pa-assign-status');
    const selectedIds = Array.from(wrap.querySelectorAll('.pa-assign-opt input:checked')).map(c => Number(c.value));

    wrap.dataset.assigned = JSON.stringify(selectedIds);
    updatePaAssignPills(wrap, selectedIds);

    statusEl.textContent = 'Saving...';
    statusEl.style.color = '#64748b';
    statusEl.style.display = 'block';

    try {
        const res = await fetch(`{{ url('/job-cards/' . $jobCard->id . '/activity') }}/${processId}/assign`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ assigned_user_ids: selectedIds })
        });
        if (!res.ok) throw new Error('Save failed');
        statusEl.textContent = 'Saved';
        statusEl.style.color = '#16a34a';
        setTimeout(() => { statusEl.style.display = 'none'; }, 1500);
    } catch (e) {
        statusEl.textContent = 'Failed to save';
        statusEl.style.color = '#dc2626';
    }
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.pa-assign-wrap')) {
        document.querySelectorAll('.pa-assign-menu').forEach(m => {
            m.style.display = 'none';
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    loadPaStaffUsers();
});

let isRewindingUnlockedState = @json($isRewindingUnlocked);
const rewindingLockedCardHtml = @json(view('job_cards.partials.rewinding-locked-card')->render());

function lockRewindingTab() {
    isRewindingUnlockedState = false;
    const container = document.getElementById('tab-rewinding-specs');
    if (container) {
        container.innerHTML = rewindingLockedCardHtml;
    }
    const tabBtn = document.getElementById('jc-tab-btn-rewinding');
    if (tabBtn && !document.getElementById('jc-rewinding-lock-icon')) {
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-lock';
        icon.id = 'jc-rewinding-lock-icon';
        icon.style.cssText = 'font-size: 0.75rem; color: #ea580c; margin-left: 4px;';
        tabBtn.appendChild(icon);
    }
    fetch(`{{ route('job-cards.rewinding.lock', $jobCard->id) }}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }
    }).catch(() => {});
}

function openRewindingTab(btn) {
    switchJcTab('rewinding-specs', btn);
    if (!isRewindingUnlockedState) {
        openRewindingPasswordModal();
    }
}

function openRewindingPasswordModal() {
    const input = document.getElementById('rewinding-password-input');
    const err = document.getElementById('rewinding-password-error');
    if (err) {
        err.style.display = 'none';
        err.textContent = '';
    }
    if (input) input.value = '';
    openModal('rewinding-password-modal');
    setTimeout(() => { if (input) input.focus(); }, 100);
}

async function submitRewindingPassword(event) {
    event.preventDefault();
    const input = document.getElementById('rewinding-password-input');
    const err = document.getElementById('rewinding-password-error');
    const btn = document.getElementById('rewinding-unlock-submit-btn');
    if (err) {
        err.style.display = 'none';
        err.textContent = '';
    }
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Verifying...';

    try {
        const res = await fetch(`{{ route('job-cards.rewinding.verify', $jobCard->id) }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ password: input ? input.value : '' })
        });
        const data = await res.json();
        if (!res.ok) {
            if (err) {
                err.textContent = data.message || 'Incorrect password.';
                err.style.display = 'block';
            }
            return;
        }

        isRewindingUnlockedState = true;
        const container = document.getElementById('tab-rewinding-specs');
        if (container && data.html) {
            container.innerHTML = data.html;
        }
        const lockIcon = document.getElementById('jc-rewinding-lock-icon');
        if (lockIcon) lockIcon.remove();

        closeModal('rewinding-password-modal');
        switchJcTab('rewinding-specs', document.getElementById('jc-tab-btn-rewinding'));
        showToast('Rewinding Specifications unlocked.');
    } catch (e) {
        if (err) {
            err.textContent = 'Network error while verifying password.';
            err.style.display = 'block';
        }
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-unlock"></i> Unlock';
    }
}

</script>
<script>
(function () {
    const motorChecklists = @json($motorChecklists);
    const savedChecklist = @json($savedChecklist);
    const motorTypeSelect = document.getElementById('jc-motor-type');
    if (!motorTypeSelect) return;

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function captureCurrentSelections() {
        const current = {};
        document.querySelectorAll('.jc-checklist-container input[type="radio"]:checked').forEach(function (radio) {
            const match = radio.name.match(/^section_checklist\[([^\]]+)\]\[([^\]]+)\]$/);
            if (!match) return;
            if (!current[match[1]]) current[match[1]] = {};
            current[match[1]][match[2]] = radio.value;
        });
        return current;
    }

    function renderChecklists(motorType) {
        const liveSelections = captureCurrentSelections();
        const sections = motorChecklists[motorType] || {};

        document.querySelectorAll('.jc-checklist-container').forEach(function (container) {
            const section = container.dataset.section;
            const items = sections[section] || {};
            const keys = Object.keys(items);

            if (!keys.length) {
                container.innerHTML = '';
                return;
            }

            let html = '<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 14px;">';
            html += '<div style="font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 8px;">Motor-Specific Checklist (Yes / No)</div>';

            keys.forEach(function (key) {
                const label = items[key];
                const savedVal = (liveSelections[section] && liveSelections[section][key] !== undefined)
                    ? liveSelections[section][key]
                    : ((savedChecklist[section] && savedChecklist[section][key] !== undefined) ? String(savedChecklist[section][key]) : '');
                const yesChecked = savedVal === '1' ? ' checked' : '';
                const noChecked = savedVal === '0' ? ' checked' : '';
                const inputName = 'section_checklist[' + escapeHtml(section) + '][' + escapeHtml(key) + ']';

                html += '<div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 5px 0; border-bottom: 1px dashed #e2e8f0;">';
                html += '<span style="font-size: 0.82rem; color: #1e293b;">' + escapeHtml(label) + '</span>';
                html += '<div style="display: inline-flex; gap: 12px; flex-shrink: 0;">';
                html += '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer;"><input type="radio" name="' + inputName + '" value="1"' + yesChecked + '> Yes</label>';
                html += '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.8rem; cursor: pointer;"><input type="radio" name="' + inputName + '" value="0"' + noChecked + '> No</label>';
                html += '</div></div>';
            });

            html += '</div>';
            container.innerHTML = html;
        });
    }

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        const $motorType = window.jQuery('#jc-motor-type');
        $motorType.select2({
            width: '100%',
            placeholder: 'Select Motor Type...'
        });
        $motorType.on('change', function () {
            renderChecklists(this.value);
        });
    } else {
        motorTypeSelect.addEventListener('change', function () {
            renderChecklists(this.value);
        });
    }

    renderChecklists(motorTypeSelect.value);
})();
</script>
@include('partials.quick-add-reason', [
    'selectId' => 'cancellation_reason_id',
    'modalId' => 'quick-reason-modal',
    'defaultType' => 'cancellation',
    'allowedTypes' => ['cancellation'],
])

<div class="erp-modal-backdrop" id="rewinding-password-modal">
    <div class="erp-modal" style="max-width: 420px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-lock" style="color: #ea580c;"></i> Rewinding Specifications Password</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('rewinding-password-modal')">&times;</button>
        </div>
        <form onsubmit="submitRewindingPassword(event)">
            <div class="erp-modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-top: 0;">
                    Enter the password to access Rewinding Specifications for <strong>{{ $jobCard->job_id }}</strong>.
                </p>
                <div class="form-group">
                    <label class="form-label required" for="rewinding-password-input">Password</label>
                    <input type="password" id="rewinding-password-input" class="form-control-erp" required autocomplete="current-password" placeholder="Enter password">
                </div>
                <div id="rewinding-password-error" style="display: none; color: #dc2626; font-size: 0.82rem; font-weight: 600;"></div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('rewinding-password-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="rewinding-unlock-submit-btn">
                    <i class="fa-solid fa-unlock"></i> Unlock
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

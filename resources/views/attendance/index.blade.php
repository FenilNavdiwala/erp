@extends('layout.app')

@section('title', 'Daily Attendance & Overtime')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Daily Attendance & Overtime</h1>
        <p class="page-subtitle">Mark daily staff attendance and overtime hours for payroll calculation</p>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('attendance.summary') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-table-list"></i> Monthly Summary
        </a>
    </div>
</div>

@if(session('success'))
    <div class="erp-card" style="background: #ecfdf5; border-color: #6ee7b7; color: #065f46; margin-bottom: 16px; padding: 12px 16px;">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    </div>
@endif

<div class="erp-card">
    <form method="GET" action="{{ route('attendance.index') }}" style="display: flex; gap: 12px; margin-bottom: 20px; align-items: center; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="margin-bottom: 4px;">Attendance Date</label>
            <input type="date" name="date" value="{{ $date }}" class="form-control-erp" onchange="this.form.submit()">
        </div>
        <div style="margin-top: 22px; display: flex; gap: 8px;">
            <button type="button" class="btn-erp btn-erp-secondary" onclick="markAllStatus('present')">
                <i class="fa-solid fa-check-double"></i> Mark All Present
            </button>
            <button type="button" class="btn-erp btn-erp-secondary" onclick="markAllStatus('holiday')">
                <i class="fa-solid fa-calendar-day"></i> Mark All Holiday
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('attendance.store-bulk') }}">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">

        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th style="width: 170px;">Status</th>
                        <th style="width: 130px;">OT Hours</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $idx => $emp)
                        @php
                            $att = $existing->get($emp->id);
                            $status = $att->status ?? 'present';
                            $ot = $att->overtime_hours ?? 0;
                            $remarks = $att->remarks ?? '';
                        @endphp
                        <tr>
                            <td class="mono"><strong>{{ $emp->employee_code }}</strong></td>
                            <td>
                                <strong>{{ $emp->name }}</strong>
                                <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $emp->designation ?? '' }}</div>
                                <input type="hidden" name="records[{{ $idx }}][user_id]" value="{{ $emp->id }}">
                            </td>
                            <td>{{ $emp->department ?? '—' }}</td>
                            <td>
                                <select name="records[{{ $idx }}][status]" class="form-control-erp att-status-select">
                                    @foreach(\App\Models\Attendance::STATUSES as $val => $label)
                                        <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.5" min="0" max="24" name="records[{{ $idx }}][overtime_hours]" value="{{ $ot }}" class="form-control-erp mono">
                            </td>
                            <td>
                                <input type="text" name="records[{{ $idx }}][remarks]" value="{{ $remarks }}" class="form-control-erp" placeholder="Optional note...">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                No active staff found. <a href="{{ url('/users') }}">Add staff in System Users & Workshop Staff first</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->isNotEmpty() && auth()->user()->hasPermission('attendance.add'))
        <div style="margin-top: 20px; display: flex; justify-content: flex-end;">
            <button type="submit" class="btn-erp btn-erp-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Attendance
            </button>
        </div>
        @endif
    </form>
</div>
@endsection

@push('scripts')
<script>
function markAllStatus(status) {
    document.querySelectorAll('.att-status-select').forEach(sel => {
        sel.value = status;
    });
}
</script>
@endpush

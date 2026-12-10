@extends('layout.app')

@section('title', 'Monthly Attendance Summary')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Monthly Attendance & Overtime Summary</h1>
        <p class="page-subtitle">Aggregated attendance and overtime hours used for payroll generation</p>
    </div>
    <div>
        <a href="{{ route('attendance.index') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Daily Attendance
        </a>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ route('attendance.summary') }}" style="display: flex; gap: 12px; margin-bottom: 20px; align-items: center; flex-wrap: wrap;">
        <select name="month" class="form-control-erp" style="width: 160px;">
            @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::createFromDate(2026, $m, 1)->format('F') }}
                </option>
            @endfor
        </select>
        <input type="number" name="year" value="{{ $year }}" min="2020" max="2099" class="form-control-erp" style="width: 110px;">
        <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-filter"></i> View</button>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Employee</th>
                    <th style="text-align: center;">Present</th>
                    <th style="text-align: center;">Half Day</th>
                    <th style="text-align: center;">Leave</th>
                    <th style="text-align: center;">Holiday</th>
                    <th style="text-align: center;">Absent</th>
                    <th style="text-align: right;">Payable Days</th>
                    <th style="text-align: right;">OT Hours</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td class="mono"><strong>{{ $r['employee']->employee_code }}</strong></td>
                        <td>{{ $r['employee']->name }}</td>
                        <td class="mono" style="text-align: center;">{{ $r['present'] }}</td>
                        <td class="mono" style="text-align: center;">{{ $r['half_day'] }}</td>
                        <td class="mono" style="text-align: center;">{{ $r['leave'] }}</td>
                        <td class="mono" style="text-align: center;">{{ $r['holiday'] }}</td>
                        <td class="mono" style="text-align: center;">{{ $r['absent'] }}</td>
                        <td class="mono" style="text-align: right; font-weight: 700;">{{ number_format($r['payable_days'], 1) }}</td>
                        <td class="mono" style="text-align: right;">{{ number_format($r['overtime_hours'], 1) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

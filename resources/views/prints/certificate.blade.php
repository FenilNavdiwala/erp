@extends('prints.layout')
@section('title', 'Test certificate '.$motor->motor_id)
@section('doc', 'TEST CERTIFICATE')
@section('docno', $motor->motor_id)
@section('body')
    <div class="meta">
        <strong>Customer:</strong> {{ $motor->customer?->name }}<br>
        <strong>Motor:</strong> {{ $motor->motor_id }} · {{ $motor->make }} {{ $motor->model }}<br>
        <strong>Rating:</strong> {{ $motor->rating_hp ? $motor->rating_hp.' HP' : '' }} {{ $motor->rating_kw ? $motor->rating_kw.' kW' : '' }}
        · {{ $motor->phase ? $motor->phase.' phase' : '' }} {{ $motor->poles ? $motor->poles.' poles' : '' }} {{ $motor->voltage }}<br>
        <strong>Job:</strong> {{ $motor->jobCard?->job_id ?: '—' }}
        · <strong>Tested:</strong> {{ $record->tested_at?->format('d/m/Y, h:i A') }} by {{ $record->tester?->name }}
    </div>
    <table>
        <thead><tr><th>Test</th><th>Result</th></tr></thead>
        <tbody>
            <tr><td>Insulation resistance (Megger)</td><td>{{ $record->insulation_resistance ?: '—' }}</td></tr>
            <tr><td>Winding resistance</td><td>{{ $record->winding_resistance ?: '—' }}</td></tr>
            <tr><td>High voltage</td><td>{{ $record->high_voltage_test ?: '—' }}</td></tr>
            <tr><td>No-load current</td><td>{{ $record->no_load_current ?: '—' }}</td></tr>
            <tr><td>Voltage</td><td>{{ $record->voltage ?: '—' }}</td></tr>
            <tr><td>Phase balance</td><td>{{ $record->current_phase_balance ?: '—' }}</td></tr>
            <tr><td>RPM</td><td>{{ $record->rpm ?: '—' }}</td></tr>
            <tr><td>Vibration</td><td>{{ $record->vibration ?: '—' }}</td></tr>
            <tr><td>Temperature</td><td>{{ $record->temperature ?: '—' }}</td></tr>
        </tbody>
    </table>
    <p class="meta"><strong>Decision:</strong> {{ strtoupper($record->result) }}</p>
    @if($record->remarks)<p class="meta">{{ $record->remarks }}</p>@endif
    @if($motor->warranty_until)
        <p class="meta"><strong>Repair warranty until:</strong> {{ $motor->warranty_until->format('d/m/Y') }} ({{ $motor->warranty_days }} days)</p>
    @endif
    <div class="sign"><div>Testing bay: {{ $record->tester?->name }}</div><div>For {{ config('erp.company_name') }}</div></div>
@endsection

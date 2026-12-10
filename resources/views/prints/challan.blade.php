@extends('prints.layout')
@section('title', $dispatch->dispatch_id)
@section('doc', 'DELIVERY CHALLAN / GATE PASS')
@section('docno', $dispatch->dispatch_id)
@section('body')
    @php $motor = $dispatch->motor; @endphp
    <div class="meta">
        <strong>Customer:</strong> {{ $dispatch->customer?->name }}<br>
        <strong>Dispatch time:</strong> {{ $dispatch->dispatched_at?->format('d/m/Y, h:i A') }}<br>
        <strong>Challan no.:</strong> {{ $dispatch->challan_number ?: $dispatch->dispatch_id }}<br>
        <strong>Transporter:</strong> {{ $dispatch->transporter ?: '—' }} · <strong>Vehicle:</strong> {{ $dispatch->vehicle_number ?: '—' }}
    </div>
    <table>
        <thead><tr><th>Motor</th><th>Make / rating</th><th>Serial</th><th>Job</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $motor?->motor_id }}</td>
                <td>{{ $motor?->make }} {{ $motor?->model }} · {{ $motor?->rating_hp ? $motor->rating_hp.' HP' : '' }}</td>
                <td>{{ $motor?->customer_serial_no ?: '—' }}</td>
                <td>{{ $dispatch->jobCard?->job_id ?: $motor?->jobCard?->job_id }}</td>
            </tr>
        </tbody>
    </table>
    <p class="meta"><strong>Accessories returned with motor</strong></p>
    <table>
        <thead><tr><th>Item</th><th>Qty</th><th>Returned</th></tr></thead>
        <tbody>
            @forelse($motor?->accessories ?? [] as $item)
                <tr>
                    <td>{{ $item['name'] ?? '' }}</td>
                    <td>{{ $item['quantity'] ?? '' }}</td>
                    <td>{{ !empty($item['returned']) ? 'Yes' : 'No' }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No accessories were recorded at inward.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($dispatch->remarks)<p class="meta">{{ $dispatch->remarks }}</p>@endif
    <div class="sign"><div>Security / gate</div><div>Customer / driver</div><div>Dispatch officer: {{ $dispatch->dispatcher?->name }}</div></div>
@endsection

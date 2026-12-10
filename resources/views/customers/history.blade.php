@extends('layout.app')
@section('title', $customer->name)
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $customer->name }}</h1>
        <p class="page-subtitle">{{ $customer->phone ?: 'No phone' }} · {{ $customer->email ?: 'No email' }} · GSTIN {{ $customer->gst_number ?: '—' }} · Outstanding ₹{{ number_format($outstanding, 2) }}</p>
    </div>
    <a href="{{ route('customers.index') }}" class="btn-erp btn-erp-secondary">Customers</a>
</div>
<div class="erp-card" style="margin-bottom:16px;">
    <h3>Repair history</h3>
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>Motor</th><th>Inward</th><th>Job</th><th>Stage</th><th>Promised</th><th>Warranty</th><th>Dispatch</th></tr></thead>
            <tbody>
                @forelse($motors as $motor)
                    <tr>
                        <td><a href="{{ route('motors.show', $motor) }}">{{ $motor->motor_id }}</a><br>{{ $motor->make }} {{ $motor->rating_hp ? $motor->rating_hp.' HP' : '' }}</td>
                        <td>{{ $motor->received_date?->format('d/m/Y') }}</td>
                        <td>@if($motor->jobCard)<a href="{{ route('job-cards.show', $motor->jobCard) }}">{{ $motor->jobCard->job_id }}</a>@else — @endif</td>
                        <td>{{ str_replace('_', ' ', $motor->status) }}</td>
                        <td>{{ $motor->promised_date?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $motor->warranty_until?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $motor->dispatch?->dispatched_at?->format('d/m/Y') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No motors received for this customer.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="erp-card">
    <h3>Invoices</h3>
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>Invoice</th><th>Date</th><th>Status</th><th>Total</th><th>Balance</th></tr></thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>
                            @if(auth()->user()->hasPermission('invoices.view') || auth()->user()->hasPermission('invoices.manage'))
                                <a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a>
                            @else
                                {{ $invoice->invoice_no }}
                            @endif
                        </td>
                        <td>{{ $invoice->invoice_date?->format('d/m/Y') }}</td>
                        <td>{{ strtoupper($invoice->status) }}</td>
                        <td>₹{{ number_format($invoice->total, 2) }}</td>
                        <td>₹{{ number_format($invoice->balance(), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

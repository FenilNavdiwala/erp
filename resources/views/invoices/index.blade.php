@extends('layout.app')
@section('title', 'Invoices')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Invoices & collections</h1>
        <p class="page-subtitle">Material ₹{{ number_format($summary['material'], 2) }} · Labour ₹{{ number_format($summary['labour'], 2) }} · Billed ₹{{ number_format($summary['billed'], 2) }} · Received ₹{{ number_format($summary['received'], 2) }} · Outstanding ₹{{ number_format($summary['outstanding'], 2) }}</p>
    </div>
    @if(auth()->user()->hasPermission('invoices.manage'))
        <a href="{{ route('invoices.create') }}" class="btn-erp btn-erp-primary">New invoice</a>
    @endif
</div>
<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Motor</th><th>Status</th><th>Total</th><th>Balance</th></tr></thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="mono"><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a></td>
                        <td>{{ $invoice->invoice_date?->format('d/m/Y') }}</td>
                        <td>{{ $invoice->customer?->name }}</td>
                        <td>{{ $invoice->motor?->motor_id ?: '—' }}</td>
                        <td>{{ strtoupper($invoice->status) }}</td>
                        <td>₹{{ number_format($invoice->total, 2) }}</td>
                        <td>₹{{ number_format($invoice->balance(), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px">{{ $invoices->links() }}</div>
</div>
@endsection

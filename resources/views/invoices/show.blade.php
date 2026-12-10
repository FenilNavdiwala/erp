@extends('layout.app')
@section('title', $invoice->invoice_no)
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $invoice->invoice_no }}</h1>
        <p class="page-subtitle">{{ $invoice->customer?->name }} · {{ strtoupper($invoice->status) }} · Balance ₹{{ number_format($invoice->balance(), 2) }}</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a class="btn-erp btn-erp-secondary" target="_blank" href="{{ route('invoices.print', $invoice) }}">Print</a>
        @if(auth()->user()->hasPermission('invoices.manage') && $invoice->paidAmount() <= 0 && $invoice->status !== 'cancelled')
            <form method="POST" action="{{ route('invoices.cancel', $invoice) }}">@csrf<button class="btn-erp btn-erp-danger" type="submit">Cancel</button></form>
        @endif
    </div>
</div>
<div class="erp-card" style="margin-bottom:16px;">
    <div class="table-responsive">
        <table class="erp-table">
            <thead><tr><th>Description</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead>
            <tbody>
                @foreach($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->quantity }} {{ $item->unit }}</td>
                        <td>{{ number_format($item->rate, 2) }}</td>
                        <td>{{ number_format($item->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p style="margin-top:12px">Material ₹{{ number_format($invoice->material_amount, 2) }} · Labour ₹{{ number_format($invoice->labour_amount, 2) }} · GST ₹{{ number_format($invoice->gst_amount, 2) }} · Total ₹{{ number_format($invoice->total, 2) }}</p>
</div>
<div class="erp-card">
    <h3>Payments</h3>
    <div class="table-responsive">
        <table class="erp-table">
            <thead><tr><th>No.</th><th>Date</th><th>Mode</th><th>Reference</th><th>Amount</th></tr></thead>
            <tbody>
                @forelse($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->payment_no }}</td>
                        <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                        <td>{{ strtoupper($payment->mode) }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td>₹{{ number_format($payment->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(auth()->user()->hasPermission('payments.record') && $invoice->status !== 'cancelled' && $invoice->balance() > 0)
        <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:16px;">
            @csrf
            <input type="number" step="0.01" min="0.01" name="amount" class="form-control-erp" placeholder="Amount" required value="{{ $invoice->balance() }}">
            <input type="date" name="payment_date" class="form-control-erp" required value="{{ date('Y-m-d') }}">
            <select name="mode" class="form-control-erp"><option value="cash">Cash</option><option value="upi">UPI</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select>
            <input name="reference" class="form-control-erp" placeholder="Reference">
            <button class="btn-erp btn-erp-primary" type="submit">Record payment</button>
        </form>
    @endif
</div>
@endsection

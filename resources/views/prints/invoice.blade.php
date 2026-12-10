@extends('prints.layout')
@section('title', $invoice->invoice_no)
@section('doc', 'TAX INVOICE')
@section('docno', $invoice->invoice_no)
@section('body')
    <div class="meta">
        <strong>Customer:</strong> {{ $invoice->customer?->name }}<br>
        <strong>GSTIN:</strong> {{ $invoice->customer?->gst_number ?: '—' }}<br>
        <strong>Invoice date:</strong> {{ $invoice->invoice_date?->format('d/m/Y') }}
        @if($invoice->motor)<br><strong>Motor:</strong> {{ $invoice->motor->motor_id }} · {{ $invoice->motor->make }} {{ $invoice->motor->model }} @endif
    </div>
    <table>
        <thead><tr><th>Description</th><th class="right">Qty</th><th>Unit</th><th class="right">Rate</th><th class="right">Amount</th></tr></thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="right">{{ number_format($item->rate, 2) }}</td>
                    <td class="right">{{ number_format($item->amount, 2) }}</td>
                </tr>
            @endforeach
            <tr><td colspan="4" class="right">Taxable value</td><td class="right">{{ number_format($invoice->taxable_amount, 2) }}</td></tr>
            <tr><td colspan="4" class="right">CGST ({{ $invoice->gst_percent / 2 }}%)</td><td class="right">{{ number_format($invoice->gst_amount / 2, 2) }}</td></tr>
            <tr><td colspan="4" class="right">SGST ({{ $invoice->gst_percent / 2 }}%)</td><td class="right">{{ number_format($invoice->gst_amount / 2, 2) }}</td></tr>
            <tr><td colspan="4" class="right"><strong>Invoice total</strong></td><td class="right"><strong>{{ number_format($invoice->total, 2) }}</strong></td></tr>
            <tr><td colspan="4" class="right">Received</td><td class="right">{{ number_format($invoice->paidAmount(), 2) }}</td></tr>
            <tr><td colspan="4" class="right"><strong>Balance</strong></td><td class="right"><strong>{{ number_format($invoice->balance(), 2) }}</strong></td></tr>
        </tbody>
    </table>
    @if($invoice->notes)<p class="meta">{{ $invoice->notes }}</p>@endif
    <div class="sign"><div>Received by customer</div><div>For {{ config('erp.company_name') }}</div></div>
@endsection

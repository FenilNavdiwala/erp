@extends('layout.app')
@section('title', 'Quotations')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Quotations</h1>
        <p class="page-subtitle">Estimate labour and materials before the job is approved</p>
    </div>
    {{-- @if(auth()->user()->hasPermission('quotations.manage'))
        <a href="{{ route('quotations.create') }}" class="btn-erp btn-erp-primary">New quotation</a>
    @endif --}}
</div>
<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>Number</th><th>Date</th><th>Customer</th><th>Motor</th><th>Status</th><th class="right">Total</th></tr></thead>
            <tbody>
                @forelse($quotations as $quotation)
                    <tr>
                        <td class="mono"><a href="{{ route('quotations.show', $quotation) }}">{{ $quotation->quotation_no }}</a></td>
                        <td>{{ $quotation->quotation_date?->format('d/m/Y') }}</td>
                        <td>{{ $quotation->customer?->name }}</td>
                        <td>{{ $quotation->motor?->motor_id ?: '—' }}</td>
                        <td>{{ strtoupper($quotation->status) }}</td>
                        <td>₹{{ number_format($quotation->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No quotations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px">{{ $quotations->links() }}</div>
</div>
@endsection

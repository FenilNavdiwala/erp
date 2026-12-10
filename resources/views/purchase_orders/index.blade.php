@extends('layout.app')
@section('title', 'Purchase orders')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Purchase orders</h1>
        <p class="page-subtitle">Order material, record the supplier bill, and receive stock against the order</p>
    </div>
    <a href="{{ route('purchase-orders.create') }}" class="btn-erp btn-erp-primary">New purchase order</a>
</div>
<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>PO</th><th>Date</th><th>Supplier</th><th>Bill</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="mono"><a href="{{ route('purchase-orders.show', $order) }}">{{ $order->po_number }}</a></td>
                        <td>{{ $order->po_date?->format('d/m/Y') }}</td>
                        <td>{{ $order->supplier?->name }}</td>
                        <td>{{ $order->bill_number ?: '—' }}</td>
                        <td>{{ strtoupper($order->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No purchase orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px">{{ $orders->links() }}</div>
</div>
@endsection

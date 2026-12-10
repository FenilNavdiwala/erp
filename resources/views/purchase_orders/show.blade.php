@extends('layout.app')
@section('title', $purchaseOrder->po_number)
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $purchaseOrder->po_number }}</h1>
        <p class="page-subtitle">{{ $purchaseOrder->supplier?->name }} · {{ strtoupper($purchaseOrder->status) }} · Bill {{ $purchaseOrder->bill_number ?: 'not entered' }}</p>
    </div>
    <a href="{{ route('purchase-orders.index') }}" class="btn-erp btn-erp-secondary">Back</a>
</div>
<div class="erp-card">
    <form method="POST" action="{{ route('purchase-orders.receive', $purchaseOrder) }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px;">
            <input name="bill_number" class="form-control-erp" placeholder="Supplier bill number" value="{{ $purchaseOrder->bill_number }}">
            <input type="date" name="bill_date" class="form-control-erp" value="{{ $purchaseOrder->bill_date?->format('Y-m-d') }}">
            <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                <div style="flex: 1; min-width: 0;">
                    <select name="location_id" id="location_id" class="form-control-erp">
                        <option value="">Store location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if(auth()->user()->hasPermission('locations.add'))
                <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickLocationModal('quick-location-modal')" title="Add Location" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                    <i class="fa-solid fa-plus"></i>
                </button>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead><tr><th>Material</th><th>Ordered</th><th>Received</th><th>Remaining</th><th>Rate</th><th>Receive now</th></tr></thead>
                <tbody>
                    @foreach($purchaseOrder->items as $item)
                        <tr>
                            <td>{{ $item->material?->name }}</td>
                            <td>{{ $item->quantity }} {{ $item->unit }}</td>
                            <td>{{ $item->received_quantity }}</td>
                            <td>{{ $item->remaining() }}</td>
                            <td>{{ number_format($item->rate, 2) }}</td>
                            <td><input type="number" step="0.001" min="0" max="{{ $item->remaining() }}" name="receive[{{ $item->id }}]" class="form-control-erp" value="0"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($purchaseOrder->status !== 'cancelled' && $purchaseOrder->status !== 'received')
            <button class="btn-erp btn-erp-primary" style="margin-top:12px" type="submit">Receive into stock</button>
        @endif
    </form>
    @if((float) $purchaseOrder->items->sum('received_quantity') <= 0 && $purchaseOrder->status !== 'cancelled')
        <form method="POST" action="{{ route('purchase-orders.cancel', $purchaseOrder) }}" style="margin-top:12px;">
            @csrf
            <button class="btn-erp btn-erp-danger" type="submit">Cancel order</button>
        </form>
    @endif
</div>
@include('partials.quick-add-location', ['selectId' => 'location_id', 'modalId' => 'quick-location-modal'])
@endsection

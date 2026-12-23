@extends('layout.app')

@section('title', 'Vendor Work Pre-list')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Vendor Work Pre-list</h1>
        <p class="page-subtitle">Maintain approved work quantities and rates by vendor for FIR-generated quotations.</p>
    </div>
    <a href="{{ url('/material-categories') }}" class="btn-erp btn-erp-secondary">
        <i class="fa-solid fa-arrow-left"></i> Master Categories
    </a>
</div>

<div class="erp-card" style="margin-bottom: 18px;">
    <h3 style="margin: 0 0 14px;">Add Vendor Work Item</h3>
    <form method="POST" action="{{ route('vendor-work-prices.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:repeat(4,minmax(160px,1fr));gap:12px;">
            <div class="form-group">
                <label class="form-label required">Vendor</label>
                <select name="supplier_id" class="form-control-erp" required>
                    <option value="">Select vendor</option>
                    @foreach($vendors->where('is_active', true) as $vendor)
                        <option value="{{ $vendor->id }}" @selected(old('supplier_id') == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label required">Work category</label>
                <select name="category" class="form-control-erp" required>
                    <option value="">Select category</option>
                    @foreach($categories as $category => $label)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label required">Work / item description</label>
                <input name="description" class="form-control-erp" value="{{ old('description') }}" maxlength="255" required>
            </div>
            <div class="form-group">
                <label class="form-label">Work type</label>
                <input name="work_type" class="form-control-erp" value="{{ old('work_type') }}" maxlength="60">
            </div>
            <div class="form-group">
                <label class="form-label required">Default quantity</label>
                <input name="quantity" type="number" min="0.001" step="0.001" class="form-control-erp" value="{{ old('quantity', '1.000') }}" required>
            </div>
            <div class="form-group">
                <label class="form-label required">Unit</label>
                <input name="unit" class="form-control-erp" value="{{ old('unit', 'Job') }}" maxlength="20" required>
            </div>
            <div class="form-group">
                <label class="form-label required">Final rate (₹)</label>
                <input name="rate" type="number" min="0.01" step="0.01" class="form-control-erp" value="{{ old('rate') }}" required>
            </div>
            <div style="display:flex;align-items:end;">
                <button class="btn-erp btn-erp-primary" type="submit">
                    <i class="fa-solid fa-plus"></i> Add to Pre-list
                </button>
            </div>
        </div>
    </form>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert" style="margin-bottom:14px;">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="erp-card">
    <h3 style="margin: 0 0 14px;">Existing Vendor Work Items</h3>
    <div style="display:grid;gap:12px;">
        @forelse($prices as $price)
            <div style="border:1px solid #cbd5e1;border-radius:8px;padding:14px;">
                <form method="POST" action="{{ route('vendor-work-prices.update', $price) }}">
                    @csrf
                    @method('PUT')
                    <div style="display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:10px;align-items:end;">
                        <div class="form-group">
                            <label class="form-label">Vendor</label>
                            <select name="supplier_id" class="form-control-erp" required>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" @selected($price->supplier_id === $vendor->id)>{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-control-erp" required>
                                @foreach($categories as $category => $label)
                                    <option value="{{ $category }}" @selected($price->category === $category)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <input name="description" class="form-control-erp" value="{{ $price->description }}" maxlength="255" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Work type</label>
                            <input name="work_type" class="form-control-erp" value="{{ $price->work_type }}" maxlength="60">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Default quantity</label>
                            <input name="quantity" type="number" min="0.001" step="0.001" class="form-control-erp" value="{{ $price->quantity }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Unit</label>
                            <input name="unit" class="form-control-erp" value="{{ $price->unit }}" maxlength="20" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Final rate (₹)</label>
                            <input name="rate" type="number" min="0.01" step="0.01" class="form-control-erp" value="{{ $price->rate }}" required>
                        </div>
                        <label style="display:flex;align-items:center;gap:6px;padding-bottom:12px;">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($price->is_active)>
                            Active for quotations
                        </label>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <span class="badge-status {{ $price->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                            {{ $price->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <div style="display:flex;gap:8px;">
                            <button class="btn-erp btn-erp-primary btn-erp-sm" type="submit">Save Item</button>
                            <button class="btn-erp btn-erp-secondary btn-erp-sm" type="submit" form="delete-vendor-price-{{ $price->id }}" @disabled($price->quotation_items_count > 0)>Delete</button>
                        </div>
                    </div>
                </form>
                <form id="delete-vendor-price-{{ $price->id }}" method="POST" action="{{ route('vendor-work-prices.destroy', $price) }}" style="display:none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        @empty
            <p style="margin:0;color:#64748b;">No vendor work pre-list items yet.</p>
        @endforelse
    </div>
</div>
@endsection

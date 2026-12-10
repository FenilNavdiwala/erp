@extends('layout.app')
@section('title', 'New invoice')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Issue invoice</h1>
        <p class="page-subtitle">Lines start from material consumed on the job. Set a material rate when a line shows 0.</p>
    </div>
    <a href="{{ route('invoices.index') }}" class="btn-erp btn-erp-secondary">Back</a>
</div>
<div class="erp-card">
    <form method="POST" action="{{ route('invoices.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
            <div class="form-group">
                <label class="form-label required" for="customer_id">Customer</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="customer_id" id="customer_id" class="form-control-erp" required>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $motor?->customer_id) == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('customers.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickCustomerModal('quick-customer-modal')" title="Add Customer / Company" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Motor</label>
                <select name="motor_id" class="form-control-erp" onchange="if(this.value) window.location='{{ route('invoices.create') }}?motor_id='+this.value">
                    <option value="">Select to load consumption</option>
                    @foreach($motors as $item)
                        <option value="{{ $item->id }}" @selected(old('motor_id', $motor?->id) == $item->id)>{{ $item->motor_id }} — {{ $item->customer?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label required">Invoice date</label>
                <input type="date" name="invoice_date" class="form-control-erp" required value="{{ old('invoice_date', date('Y-m-d')) }}">
            </div>
            <div class="form-group">
                <label class="form-label">Labour (₹)</label>
                <input type="number" step="0.01" min="0" name="labour_amount" class="form-control-erp" value="{{ old('labour_amount', $labour) }}">
            </div>
            <div class="form-group">
                <label class="form-label">GST %</label>
                <input type="number" step="0.01" name="gst_percent" class="form-control-erp" value="{{ old('gst_percent', config('erp.default_gst_percent')) }}">
            </div>
        </div>
        @if($quotation)
            <p style="font-size:0.85rem;color:#047857;">Labour taken from approved quotation {{ $quotation->quotation_no }}.</p>
        @endif
        @php
            $oldLines = old('lines', $lines ?? []);
            $rows = is_array($oldLines) && count($oldLines) > 0
                ? array_values($oldLines)
                : [['description' => '', 'quantity' => '', 'unit' => 'kg', 'rate' => '', 'material_id' => '', 'line_type' => 'material']];
        @endphp
        <div class="quote-line-toolbar">
            <h3>Lines</h3>
            <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" id="add-line">
                <i class="fa-solid fa-plus"></i> Add item
            </button>
        </div>
        <div class="table-responsive">
            <table class="erp-table" id="line-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th>Rate</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="line-body">
                    @foreach($rows as $i => $line)
                        <tr>
                            <td>
                                <input name="lines[{{ $i }}][description]" class="form-control-erp" value="{{ $line['description'] ?? '' }}">
                                <input type="hidden" name="lines[{{ $i }}][material_id]" value="{{ $line['material_id'] ?? '' }}">
                                <input type="hidden" name="lines[{{ $i }}][line_type]" value="{{ $line['line_type'] ?? 'material' }}">
                            </td>
                            <td><input type="number" step="0.001" min="0" name="lines[{{ $i }}][quantity]" class="form-control-erp" value="{{ $line['quantity'] ?? '' }}"></td>
                            <td><input name="lines[{{ $i }}][unit]" class="form-control-erp" value="{{ $line['unit'] ?? 'kg' }}"></td>
                            <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][rate]" class="form-control-erp" value="{{ $line['rate'] ?? '' }}"></td>
                            <td>
                                @if($i > 0)
                                    <button type="button" class="remove-line" title="Delete item" aria-label="Delete item">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="form-group" style="margin-top:14px">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control-erp" rows="2">{{ old('notes') }}</textarea>
        </div>
        <button class="btn-erp btn-erp-primary" type="submit">Issue invoice</button>
    </form>
</div>
@include('partials.quick-add-customer', ['selectId' => 'customer_id', 'modalId' => 'quick-customer-modal'])
@endsection

@push('styles')
<style>
    .quote-line-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 6px 0 12px;
    }
    .quote-line-toolbar h3 {
        margin: 0;
        font-size: 1rem;
    }
    #line-table .remove-line {
        width: 36px;
        height: 36px;
        min-width: 36px;
        min-height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fff;
        color: #dc2626;
        cursor: pointer;
        line-height: 1;
    }
    #line-table .remove-line:hover {
        background: #fef2f2;
        border-color: #dc2626;
    }
    #line-table td:last-child,
    #line-table th:last-child {
        width: 52px;
        text-align: center;
        white-space: nowrap;
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        var body = document.getElementById('line-body');
        var addButton = document.getElementById('add-line');
        if (!body || !addButton) return;

        function nextIndex() {
            return body.querySelectorAll('tr').length;
        }

        function reindex() {
            body.querySelectorAll('tr').forEach(function (row, index) {
                row.querySelectorAll('input').forEach(function (input) {
                    input.name = input.name.replace(/lines\[\d+\]/, 'lines[' + index + ']');
                });
                var button = row.querySelector('.remove-line');
                if (button) button.hidden = index === 0;
            });
        }

        function bindRemove(button) {
            button.addEventListener('click', function () {
                if (button.closest('tr') === body.querySelector('tr')) return;
                button.closest('tr').remove();
                reindex();
            });
        }

        function addRow() {
            var index = nextIndex();
            var row = document.createElement('tr');
            row.innerHTML =
                '<td><input name="lines[' + index + '][description]" class="form-control-erp">' +
                '<input type="hidden" name="lines[' + index + '][material_id]" value="">' +
                '<input type="hidden" name="lines[' + index + '][line_type]" value="material"></td>' +
                '<td><input type="number" step="0.001" min="0" name="lines[' + index + '][quantity]" class="form-control-erp"></td>' +
                '<td><input name="lines[' + index + '][unit]" class="form-control-erp" value="kg"></td>' +
                '<td><input type="number" step="0.01" min="0" name="lines[' + index + '][rate]" class="form-control-erp"></td>' +
                '<td><button type="button" class="remove-line" title="Delete item" aria-label="Delete item"><i class="fa-solid fa-trash"></i></button></td>';
            body.appendChild(row);
            bindRemove(row.querySelector('.remove-line'));
            reindex();
            row.querySelector('input').focus();
        }

        body.querySelectorAll('.remove-line').forEach(bindRemove);
        addButton.addEventListener('click', addRow);
    })();
</script>
@endpush

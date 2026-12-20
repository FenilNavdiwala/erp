@extends('layout.app')

@section('title', 'Material Inventory & Stock Management')

@push('styles')
<style>
    .inv-nav { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 14px; }
    .inv-crumb { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; color: var(--text-muted); font-size: 0.82rem; }
    .inv-crumb button { border: 0; background: none; color: var(--primary); cursor: pointer; font-weight: 600; padding: 0; }
    .inv-back { display: none; }
    .inv-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    .inv-stat { background: #fff; border: 1px solid var(--surface-border); border-radius: 14px; padding: 16px 18px; }
    .inv-stat span { display: block; color: var(--text-muted); font-size: 0.75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .inv-stat strong { display: block; margin-top: 6px; font-size: 1.35rem; }
    .inv-toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
    .inv-toolbar .form-control-erp { min-width: 180px; }
    .inv-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
    .inv-card { background: #fff; border: 1px solid var(--surface-border); border-radius: 16px; padding: 16px; cursor: pointer; text-align: left; transition: .15s ease; }
    .inv-card:hover { border-color: var(--primary); box-shadow: 0 8px 20px rgba(15, 23, 42, .06); }
    .inv-card-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; background: #eff6ff; color: var(--primary); margin-bottom: 12px; }
    .inv-card h3 { margin: 0; font-size: 0.98rem; }
    .inv-card p { margin: 6px 0 0; color: var(--text-muted); font-size: 0.8rem; }
    .inv-meta { display: flex; justify-content: space-between; margin-top: 12px; font-size: 0.78rem; color: #334155; }
    .inv-low { color: #b45309; font-weight: 700; }
    .inv-status { display: inline-flex; padding: 3px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
    .inv-status.OK { background: #ecfdf5; color: #047857; }
    .inv-status.LOW { background: #fffbeb; color: #b45309; }
    .inv-status.OUT { background: #fef2f2; color: #b91c1c; }
    .inv-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .inv-alert { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; }
    @media (max-width: 900px) { .inv-summary { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 640px) { .inv-summary { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Material Inventory & Stock Management</h1>
        <p class="page-subtitle">Category cards, live stock balances, barcode lookup, and inventory actions</p>
    </div>
    <div class="inv-actions">
        @if($canManageCategories)
            <a href="{{ url('/material-categories') }}" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-layer-group"></i> Manage Categories</a>
        @endif
        @if($canManageMaterials)
            <a href="{{ url('/materials') }}" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-cubes"></i> Manage Materials</a>
        @endif
        <a href="#" id="export-excel" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-file-excel"></i> Excel</a>
        <a href="#" id="export-pdf" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-file-pdf"></i> PDF</a>
    </div>
</div>

<div class="inv-nav">
    <button type="button" class="btn-erp btn-erp-secondary inv-back" id="inv-back" onclick="goBack()">
        <i class="fa-solid fa-arrow-left"></i> <span id="inv-back-label">Back to Categories</span>
    </button>
    <div class="inv-crumb" id="inv-crumb">
        <button type="button" onclick="showCategories()">Inventory</button>
    </div>
</div>

<div class="inv-summary" id="inv-summary"></div>
<div id="inv-alerts"></div>

<div class="erp-card">
    <div class="inv-toolbar">
        <input type="text" id="inv-search" class="form-control-erp" placeholder="Search material, code, or specification">
        <select id="inv-stock-status" class="form-control-erp">
            <option value="">All stock statuses</option>
            <option value="OK">OK</option>
            <option value="LOW">Low</option>
            <option value="OUT">Out of stock</option>
        </select>
        <input type="text" id="inv-barcode" class="form-control-erp" placeholder="Scan barcode / lot / material code">
        <button type="button" class="btn-erp btn-erp-primary" onclick="scanBarcode()"><i class="fa-solid fa-barcode"></i> Scan</button>
        <button type="button" class="btn-erp btn-erp-secondary" onclick="openCameraScanner('inv-barcode', function () { scanBarcode(); })"><i class="fa-solid fa-camera"></i> Camera</button>
        <button type="button" class="btn-erp btn-erp-secondary" onclick="loadHistory()"><i class="fa-solid fa-clock-rotate-left"></i> History</button>
        @if($canStockIn)
            <button type="button" class="btn-erp btn-erp-primary" onclick="openAction('in')"><i class="fa-solid fa-dolly"></i> Stock In</button>
        @endif
        @if($canStockOut)
            <button type="button" class="btn-erp btn-erp-secondary" onclick="openAction('out')"><i class="fa-solid fa-hand-holding-hand"></i> Stock Out</button>
        @endif
        @if($canAdjust || $canStockIn)
            <button type="button" class="btn-erp btn-erp-secondary" onclick="openAction('transfer')"><i class="fa-solid fa-right-left"></i> Transfer</button>
        @endif
        @if($canAdjust)
            <button type="button" class="btn-erp btn-erp-secondary" onclick="openAction('adjust')"><i class="fa-solid fa-sliders"></i> Adjust</button>
        @endif
    </div>

    <div id="inv-categories" class="inv-cards"></div>
    <div id="inv-subcategories" class="inv-cards" style="display:none;"></div>
    <div id="inv-table-wrap" style="display:none;">
        <div class="inv-actions" style="margin-bottom: 12px;">
            <button type="button" class="btn-erp btn-erp-secondary" onclick="goBack()">
                <i class="fa-solid fa-arrow-left"></i> Back
            </button>
        </div>
        <div class="table-responsive">
            <table class="erp-table" id="inv-stock-table">
                <thead>
                    <tr>
                        <th>Material Code</th>
                        <th>Material Name</th>
                        <th>Specification</th>
                        <th>Unit</th>
                        <th>Opening Stock</th>
                        <th>Received Quantity</th>
                        <th>Issued Quantity</th>
                        <th>Available Stock</th>
                        <th>Minimum Stock</th>
                        @if($canSeeRates)
                            <th>Unit Price</th>
                            <th>Total Stock Value</th>
                        @endif
                        <th>Stock Status</th>
                    </tr>
                </thead>
                <tbody id="inv-stock-body"></tbody>
            </table>
        </div>
    </div>
    <div id="inv-history-wrap" style="display:none; margin-top: 8px;">
        <div class="inv-actions" style="margin-bottom: 12px;">
            <button type="button" class="btn-erp btn-erp-secondary" onclick="goBack()">
                <i class="fa-solid fa-arrow-left"></i> Back
            </button>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Txn</th>
                        <th>Type</th>
                        <th>Material</th>
                        <th>Lot</th>
                        <th>Qty</th>
                        <th>Balance</th>
                        <th>User</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody id="inv-history-body"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="erp-modal-backdrop" id="inv-action-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="inv-action-title">Stock Action</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('inv-action-modal')">&times;</button>
        </div>
        <form id="inv-action-form" onsubmit="submitAction(event)">
            <div class="erp-modal-body" id="inv-action-fields"></div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('inv-action-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const inventoryState = { category: null, subcategory: null, overview: null, rows: [], mode: 'categories', previousMode: 'categories' };
    let inventoryHistoryReady = false;
    const canSeeRates = @json($canSeeRates);
    const locations = @json($locations);
    const suppliers = @json($suppliers);
    const reasons = @json($reasons);
    const motors = @json($motors);

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char];
        });
    }

    function money(value) {
        return '₹ ' + Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function qty(value) {
        return Number(value || 0).toFixed(3);
    }

    async function api(url, options) {
        const res = await fetch(url, Object.assign({
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' }
        }, options || {}));
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Request failed');
        return data;
    }

    function setCrumb() {
        const parts = ['<button type="button" onclick="showCategories()">Inventory</button>'];
        if (inventoryState.category) {
            parts.push('<span>/</span><button type="button" onclick="showSubcategories(' + inventoryState.category.id + ')">' + escapeHtml(inventoryState.category.name) + '</button>');
        }
        if (inventoryState.subcategory) {
            parts.push('<span>/</span><span>' + escapeHtml(inventoryState.subcategory.name) + '</span>');
        } else if (inventoryState.mode === 'stock' && inventoryState.category) {
            parts.push('<span>/</span><span>All materials</span>');
        }
        if (inventoryState.mode === 'history') {
            parts.push('<span>/</span><span>History</span>');
        }
        document.getElementById('inv-crumb').innerHTML = parts.join('');
        updateBackButton();
    }

    function updateBackButton() {
        const button = document.getElementById('inv-back');
        const label = document.getElementById('inv-back-label');
        if (inventoryState.mode === 'categories') {
            button.style.display = 'none';
            return;
        }
        button.style.display = 'inline-flex';
        if (inventoryState.mode === 'history') {
            label.textContent = 'Back';
        } else if (inventoryState.mode === 'stock') {
            label.textContent = inventoryState.category ? 'Back to Subcategories' : 'Back to Categories';
        } else {
            label.textContent = 'Back to Categories';
        }
    }

    function goBack() {
        if (inventoryState.mode === 'history') {
            restorePreviousView();
            return;
        }
        if (inventoryState.mode === 'stock' && inventoryState.category) {
            showSubcategories(inventoryState.category.id);
            return;
        }
        showCategories();
    }

    function restorePreviousView() {
        if (inventoryState.previousMode === 'stock' && inventoryState.category) {
            showStock(inventoryState.category.id, inventoryState.subcategory ? inventoryState.subcategory.id : null);
            return;
        }
        if (inventoryState.previousMode === 'subcategories' && inventoryState.category) {
            showSubcategories(inventoryState.category.id);
            return;
        }
        showCategories();
    }

    function inventoryHash() {
        if (inventoryState.mode === 'history') return '#history';
        if (inventoryState.mode === 'stock' && inventoryState.category && inventoryState.subcategory) {
            return '#category/' + inventoryState.category.id + '/sub/' + inventoryState.subcategory.id;
        }
        if (inventoryState.mode === 'stock' && inventoryState.category) {
            return '#category/' + inventoryState.category.id + '/all';
        }
        if (inventoryState.mode === 'subcategories' && inventoryState.category) {
            return '#category/' + inventoryState.category.id;
        }
        return '#categories';
    }

    function syncInventoryHistory(replace) {
        const hash = inventoryHash();
        if (!inventoryHistoryReady || replace) {
            history.replaceState({ inventory: true }, '', hash);
            inventoryHistoryReady = true;
            return;
        }
        if (location.hash !== hash) {
            history.pushState({ inventory: true }, '', hash);
        }
    }

    function applyInventoryHash() {
        const hash = (location.hash || '#categories').replace(/^#/, '');
        if (hash === 'history') {
            loadHistory(true);
            return;
        }
        const subMatch = hash.match(/^category\/(\d+)\/sub\/(\d+)$/);
        if (subMatch) {
            showStock(Number(subMatch[1]), Number(subMatch[2]), true);
            return;
        }
        const allMatch = hash.match(/^category\/(\d+)\/all$/);
        if (allMatch) {
            showStock(Number(allMatch[1]), null, true);
            return;
        }
        const categoryMatch = hash.match(/^category\/(\d+)$/);
        if (categoryMatch) {
            showSubcategories(Number(categoryMatch[1]), true);
            return;
        }
        showCategories(true);
    }

    function renderSummary(summary) {
        document.getElementById('inv-summary').innerHTML = [
            ['Materials', summary.materials],
            ['Available Stock', qty(summary.available_stock)],
            ['Low / Out', summary.low_stock],
            [canSeeRates ? 'Inventory Value' : 'Categories', canSeeRates ? money(summary.stock_value) : summary.categories]
        ].map(function (item) {
            return '<div class="inv-stat"><span>' + item[0] + '</span><strong>' + item[1] + '</strong></div>';
        }).join('');
    }

    function renderAlerts(rows) {
        const box = document.getElementById('inv-alerts');
        if (!rows.length) { box.innerHTML = ''; return; }
        box.innerHTML = '<div class="inv-alert"><strong>Low-stock alerts:</strong> ' + rows.slice(0, 6).map(function (row) {
            return escapeHtml(row.name) + ' (' + qty(row.available_stock) + ' ' + escapeHtml(row.unit) + ')';
        }).join(', ') + (rows.length > 6 ? '…' : '') + '</div>';
    }

    async function loadOverview() {
        const data = await api(APP_URL + '/inventory/overview');
        inventoryState.overview = data;
        renderSummary(data.summary);
        renderAlerts(data.low_stock || []);
        applyInventoryHash();
    }

    function showCategories(fromHistory) {
        inventoryState.mode = 'categories';
        inventoryState.category = null;
        inventoryState.subcategory = null;
        setCrumb();
        syncInventoryHistory(!!fromHistory);
        document.getElementById('inv-subcategories').style.display = 'none';
        document.getElementById('inv-table-wrap').style.display = 'none';
        document.getElementById('inv-history-wrap').style.display = 'none';
        const wrap = document.getElementById('inv-categories');
        wrap.style.display = 'grid';
        const categories = inventoryState.overview?.categories || [];
        wrap.innerHTML = categories.map(function (category) {
            return '<button type="button" class="inv-card" onclick="showSubcategories(' + category.id + ')">' +
                '<div class="inv-card-icon"><i class="fa-solid ' + category.icon + '"></i></div>' +
                '<h3>' + (category.code ? escapeHtml(category.code) + ' · ' : '') + escapeHtml(category.name) + '</h3>' +
                '<p>' + category.subcategory_count + ' subcategories · ' + category.material_count + ' materials</p>' +
                '<div class="inv-meta"><span>' + qty(category.available_stock) + ' in stock</span>' +
                '<span class="' + (category.low_stock_count ? 'inv-low' : '') + '">' + category.low_stock_count + ' alerts</span></div></button>';
        }).join('') || '<p class="erp-table-empty">No active main categories found.</p>';
    }

    function showSubcategories(categoryId, fromHistory) {
        const category = (inventoryState.overview?.categories || []).find(item => item.id === categoryId);
        if (!category) return;
        inventoryState.mode = 'subcategories';
        inventoryState.category = category;
        inventoryState.subcategory = null;
        setCrumb();
        syncInventoryHistory(!!fromHistory);
        document.getElementById('inv-categories').style.display = 'none';
        document.getElementById('inv-table-wrap').style.display = 'none';
        document.getElementById('inv-history-wrap').style.display = 'none';
        const wrap = document.getElementById('inv-subcategories');
        wrap.style.display = 'grid';
        const cards = ['<button type="button" class="inv-card" onclick="showCategories()">' +
            '<div class="inv-card-icon"><i class="fa-solid fa-arrow-left"></i></div>' +
            '<h3>Back to Categories</h3><p>Return to main material categories</p></button>'];
        (category.subcategories || []).forEach(function (sub) {
            cards.push('<button type="button" class="inv-card" onclick="showStock(' + category.id + ', ' + sub.id + ')">' +
                '<div class="inv-card-icon"><i class="fa-solid fa-folder-open"></i></div>' +
                '<h3>' + escapeHtml(sub.name) + '</h3>' +
                '<p>' + sub.material_count + ' materials</p>' +
                '<div class="inv-meta"><span>' + qty(sub.available_stock) + ' in stock</span>' +
                '<span class="' + (sub.low_stock_count ? 'inv-low' : '') + '">' + sub.low_stock_count + ' alerts</span></div></button>');
        });
        cards.push('<button type="button" class="inv-card" onclick="showStock(' + category.id + ', null)">' +
            '<div class="inv-card-icon"><i class="fa-solid fa-boxes-stacked"></i></div>' +
            '<h3>All ' + escapeHtml(category.name) + '</h3><p>Materials in this main category</p></button>');
        wrap.innerHTML = cards.join('');
    }

    async function showStock(categoryId, subcategoryId, fromHistory) {
        const category = (inventoryState.overview?.categories || []).find(item => item.id === categoryId) || null;
        inventoryState.mode = 'stock';
        inventoryState.category = category;
        inventoryState.subcategory = (category && subcategoryId) ? (category.subcategories || []).find(item => item.id === subcategoryId) : null;
        setCrumb();
        syncInventoryHistory(!!fromHistory);
        document.getElementById('inv-categories').style.display = 'none';
        document.getElementById('inv-subcategories').style.display = 'none';
        document.getElementById('inv-history-wrap').style.display = 'none';
        document.getElementById('inv-table-wrap').style.display = 'block';
        const params = new URLSearchParams();
        if (categoryId) params.set('category_id', categoryId);
        if (subcategoryId) params.set('subcategory_id', subcategoryId);
        if (document.getElementById('inv-search').value) params.set('search', document.getElementById('inv-search').value);
        if (document.getElementById('inv-stock-status').value) params.set('stock_status', document.getElementById('inv-stock-status').value);
        const data = await api(APP_URL + '/inventory/stock?' + params.toString());
        inventoryState.rows = data.rows || [];
        renderStockTable(inventoryState.rows);
        updateExportLinks();
    }

    function renderStockTable(rows) {
        const body = document.getElementById('inv-stock-body');
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="12"><p class="erp-table-empty">No materials match this view.</p></td></tr>';
            return;
        }
        body.innerHTML = rows.map(function (row) {
            return '<tr>' +
                '<td class="mono"><strong>' + escapeHtml(row.code) + '</strong></td>' +
                '<td>' + escapeHtml(row.name) + '</td>' +
                '<td>' + escapeHtml(row.specification) + '</td>' +
                '<td>' + escapeHtml(row.unit) + '</td>' +
                '<td class="mono">' + qty(row.opening_stock) + '</td>' +
                '<td class="mono">' + qty(row.received_quantity) + '</td>' +
                '<td class="mono">' + qty(row.issued_quantity) + '</td>' +
                '<td class="mono"><strong>' + qty(row.available_stock) + '</strong></td>' +
                '<td class="mono">' + qty(row.minimum_stock) + '</td>' +
                (canSeeRates ? '<td class="mono">' + money(row.unit_price) + '</td><td class="mono">' + money(row.total_stock_value) + '</td>' : '') +
                '<td><span class="inv-status ' + row.stock_status + '">' + row.stock_status + '</span></td>' +
                '</tr>';
        }).join('');
    }

    async function loadHistory(fromHistory) {
        if (inventoryState.mode !== 'history') {
            inventoryState.previousMode = inventoryState.mode;
        }
        inventoryState.mode = 'history';
        setCrumb();
        syncInventoryHistory(!!fromHistory);
        document.getElementById('inv-categories').style.display = 'none';
        document.getElementById('inv-subcategories').style.display = 'none';
        document.getElementById('inv-table-wrap').style.display = 'none';
        document.getElementById('inv-history-wrap').style.display = 'block';
        const data = await api(APP_URL + '/inventory/history');
        document.getElementById('inv-history-body').innerHTML = (data.transactions || []).map(function (txn) {
            return '<tr><td class="mono">' + escapeHtml(txn.transaction_id) + '</td><td>' + escapeHtml(txn.type) + '</td><td>' + escapeHtml(txn.material || '—') +
                '</td><td>' + escapeHtml(txn.lot_number || '—') + '</td><td class="mono">' + qty(txn.quantity) + '</td><td class="mono">' +
                qty(txn.balance_after) + '</td><td>' + escapeHtml(txn.performed_by || '—') + '</td><td>' + escapeHtml(txn.transaction_date || '—') + '</td></tr>';
        }).join('') || '<tr><td colspan="8"><p class="erp-table-empty">No stock transactions yet.</p></td></tr>';
    }

    async function scanBarcode() {
        const code = document.getElementById('inv-barcode').value.trim();
        if (!code) return;
        try {
            const data = await api(APP_URL + '/inventory/barcode/' + encodeURIComponent(code));
            const material = data.material || data.lot.material;
            if (material.category_id) {
                await showStock(material.category_id, material.subcategory_id || null);
                document.getElementById('inv-search').value = material.code;
                await showStock(material.category_id, material.subcategory_id || null);
            }
            showToast((data.type === 'lot' ? 'Lot ' + data.lot.lot_number + ' · ' : '') + material.name + ' · available ' + qty(material.available_stock) + ' ' + material.unit);
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function optionList(items, valueKey, labelKey) {
        return items.map(item => '<option value="' + item[valueKey] + '">' + item[labelKey] + '</option>').join('');
    }

    function lotOptions() {
        const lots = [];
        (inventoryState.rows || []).forEach(function (row) {
            (row.lots || []).forEach(function (lot) {
                lots.push({ id: lot.id, label: lot.lot_number + ' · ' + row.name + ' · ' + qty(lot.current_weight) + ' ' + row.unit });
            });
        });
        return lots.map(lot => '<option value="' + lot.id + '">' + lot.label + '</option>').join('');
    }

    async function ensureLotsLoaded() {
        if (inventoryState.rows.length && inventoryState.rows[0].lots) return;
        const data = await api(APP_URL + '/inventory/stock');
        inventoryState.rows = data.rows || [];
    }

    async function openAction(mode) {
        await ensureLotsLoaded();
        const materials = inventoryState.rows.length ? inventoryState.rows : ((await api(APP_URL + '/inventory/stock')).rows || []);
        inventoryState.rows = materials;
        const fields = document.getElementById('inv-action-fields');
        document.getElementById('inv-action-form').dataset.mode = mode;
        if (mode === 'in') {
            document.getElementById('inv-action-title').innerText = 'Stock In';
            fields.innerHTML = '<div class="form-group"><label class="form-label required">Material</label><select name="material_id" class="form-control-erp" required>' +
                materials.map(row => '<option value="' + row.id + '">' + row.code + ' · ' + row.name + '</option>').join('') +
                '</select></div><div class="form-group"><label class="form-label required">Quantity</label><input name="quantity" type="number" step="0.001" class="form-control-erp" required></div>' +
                '<div class="form-group"><label class="form-label">Location</label><select name="location_id" class="form-control-erp"><option value="">Select location</option>' + optionList(locations, 'id', 'name') + '</select></div>' +
                '<div class="form-group"><label class="form-label">Supplier</label><select name="supplier_id" class="form-control-erp"><option value="">Optional</option>' + optionList(suppliers, 'id', 'name') + '</select></div>' +
                (canSeeRates ? '<div class="form-group"><label class="form-label">Unit Price</label><input name="unit_rate" type="number" step="0.01" class="form-control-erp"></div>' : '') +
                '<div class="form-group"><label class="form-label">Remarks</label><input name="remarks" class="form-control-erp"></div>';
        } else if (mode === 'out') {
            document.getElementById('inv-action-title').innerText = 'Stock Out';
            fields.innerHTML = '<div class="form-group"><label class="form-label required">Lot</label><select name="material_lot_id" class="form-control-erp" required>' + lotOptions() + '</select></div>' +
                '<div class="form-group"><label class="form-label required">Quantity</label><input name="quantity" type="number" step="0.001" class="form-control-erp" required></div>' +
                '<div class="form-group"><label class="form-label">Motor / Job</label><select name="motor_id" class="form-control-erp"><option value="">General stock out</option>' + optionList(motors, 'id', 'motor_id') + '</select></div>' +
                '<div class="form-group"><label class="form-label">Remarks</label><input name="remarks" class="form-control-erp"></div>';
        } else if (mode === 'transfer') {
            document.getElementById('inv-action-title').innerText = 'Stock Transfer';
            fields.innerHTML = '<div class="form-group"><label class="form-label required">Source Lot</label><select name="material_lot_id" class="form-control-erp" required>' + lotOptions() + '</select></div>' +
                '<div class="form-group"><label class="form-label required">Destination Location</label><select name="to_location_id" class="form-control-erp" required>' + optionList(locations, 'id', 'name') + '</select></div>' +
                '<div class="form-group"><label class="form-label required">Quantity</label><input name="quantity" type="number" step="0.001" class="form-control-erp" required></div>' +
                '<div class="form-group"><label class="form-label">Remarks</label><input name="remarks" class="form-control-erp"></div>';
        } else {
            document.getElementById('inv-action-title').innerText = 'Stock Adjustment';
            fields.innerHTML = '<div class="form-group"><label class="form-label required">Lot</label><select name="material_lot_id" class="form-control-erp" required>' + lotOptions() + '</select></div>' +
                '<div class="form-group"><label class="form-label required">Type</label><select name="type" class="form-control-erp"><option value="adjustment">Adjustment</option><option value="scrap">Scrap</option></select></div>' +
                '<div class="form-group"><label class="form-label required">Quantity (+/-)</label><input name="quantity" type="number" step="0.001" class="form-control-erp" required></div>' +
                '<div class="form-group"><label class="form-label required">Reason</label><select name="reason_id" class="form-control-erp" required>' + reasons.map(r => '<option value="' + r.id + '">' + r.description + '</option>').join('') + '</select></div>' +
                '<div class="form-group"><label class="form-label required">Remarks</label><input name="remarks" class="form-control-erp" required></div>';
        }
        openModal('inv-action-modal');
    }

    async function submitAction(event) {
        event.preventDefault();
        const form = event.target;
        const mode = form.dataset.mode;
        const payload = Object.fromEntries(new FormData(form).entries());
        Object.keys(payload).forEach(function (key) { if (payload[key] === '') payload[key] = null; });
        const urls = { in: '/inventory/stock-in', out: '/inventory/stock-out', transfer: '/inventory/transfer', adjust: '/inventory/adjust' };
        try {
            const data = await api(APP_URL + urls[mode], { method: 'POST', body: JSON.stringify(payload) });
            closeModal('inv-action-modal');
            showToast(data.message || 'Saved');
            await loadOverview();
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function updateExportLinks() {
        const params = new URLSearchParams();
        if (inventoryState.category) params.set('category_id', inventoryState.category.id);
        if (inventoryState.subcategory) params.set('subcategory_id', inventoryState.subcategory.id);
        document.getElementById('export-excel').href = APP_URL + '/inventory/export/excel?' + params.toString();
        document.getElementById('export-pdf').href = APP_URL + '/inventory/export/pdf?' + params.toString();
    }

    document.getElementById('inv-search').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            showStock(inventoryState.category ? inventoryState.category.id : null, inventoryState.subcategory ? inventoryState.subcategory.id : null);
        }
    });
    document.getElementById('inv-stock-status').addEventListener('change', function () {
        showStock(inventoryState.category ? inventoryState.category.id : null, inventoryState.subcategory ? inventoryState.subcategory.id : null);
    });
    document.getElementById('inv-barcode').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); scanBarcode(); }
    });

    window.addEventListener('popstate', function () {
        if (!inventoryState.overview) return;
        applyInventoryHash();
    });

    updateExportLinks();
    loadOverview().catch(function (err) { showToast(err.message, 'error'); });
</script>
@endpush

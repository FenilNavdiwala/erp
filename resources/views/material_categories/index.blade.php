@extends('layout.app')

@section('title', 'Material Categories')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Material Categories</h1>
        <p class="page-subtitle">Add and rename the categories used on materials, stock, and reports</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddCategoryModal()">
            <i class="fa-solid fa-plus"></i> Add Category
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/material-categories') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 240px;">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control-erp" placeholder="Search category name">
        </div>
        <div style="width: 160px;">
            <select name="status" class="form-control-erp">
                <option value="active" {{ request('status', 'active') === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="{{ url('/material-categories') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Materials</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>
                            <div style="font-weight: 600;">{{ $category->name }}</div>
                        </td>
                        <td>{{ $category->materials_count }}</td>
                        <td>
                            <span class="badge-status {{ $category->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editCategory(@json($category))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleCategoryStatus({{ $category->id }})">
                                <i class="fa-solid {{ $category->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <p class="erp-table-empty">No categories match this filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $categories->links() }}
    </div>
</div>

<div class="erp-modal-backdrop" id="category-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="category-modal-title">Add Category</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('category-modal')">&times;</button>
        </div>
        <form id="category-form" onsubmit="saveCategory(event)">
            <input type="hidden" id="category-id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="category-name">Category Name</label>
                    <input type="text" id="category-name" class="form-control-erp" required maxlength="100" placeholder="e.g., Insulation Tape">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('category-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-category-btn">Save Category</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddCategoryModal() {
        document.getElementById('category-modal-title').innerText = 'Add Category';
        document.getElementById('category-form').reset();
        document.getElementById('category-id').value = '';
        openModal('category-modal');
    }

    function editCategory(category) {
        document.getElementById('category-modal-title').innerText = 'Edit Category';
        document.getElementById('category-id').value = category.id;
        document.getElementById('category-name').value = category.name;
        openModal('category-modal');
    }

    async function saveCategory(e) {
        e.preventDefault();
        const id = document.getElementById('category-id').value;
        const url = id ? `${APP_URL}/api/material-categories/${id}` : `${APP_URL}/api/material-categories`;
        const method = id ? 'PUT' : 'POST';
        const btn = document.getElementById('save-category-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ name: document.getElementById('category-name').value })
            });
            const data = await res.json();
            if (res.ok) {
                closeModal('category-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const message = data.errors && data.errors.name ? data.errors.name[0] : (data.message || 'Error saving category');
                showToast(message, 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Category';
        }
    }

    async function toggleCategoryStatus(id) {
        const result = await swalConfirm('Change Category Status', 'Inactive categories disappear from the material dropdown.');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/material-categories/${id}/toggle-status`, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Error', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush

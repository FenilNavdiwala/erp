@extends('layout.app')

@section('title', 'Material Categories')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Material Categories</h1>
        <p class="page-subtitle">Manage main categories and the subcategories used on materials, stock, and reports</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @if(auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin())
        <a href="{{ route('vendor-work-prices.index') }}" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-list-check"></i> Vendor Work Pre-list
        </a>
        @endif
        <a href="{{ url('/inventory') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to Inventory
        </a>
        <button type="button" class="btn-erp btn-erp-secondary" onclick="openAddSubcategoryModal()">
            <i class="fa-solid fa-plus"></i> Add Subcategory
        </button>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddCategoryModal()">
            <i class="fa-solid fa-plus"></i> Add Category
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/material-categories') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 240px;">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control-erp" placeholder="Search category or subcategory">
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
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Type</th>
                    <th>Subcategories</th>
                    <th>Materials</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 130px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>
                            <div style="font-weight: 600;">
                                @if($category->code)
                                    <span class="mono" style="color: var(--text-muted); margin-right: 6px;">{{ $category->code }}</span>
                                @endif
                                {{ $category->name }}
                            </div>
                        </td>
                        <td>Main</td>
                        <td>{{ $category->children_count }}</td>
                        <td>{{ $category->materials_count }}</td>
                        <td>
                            <span class="badge-status {{ $category->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openAddSubcategoryModal({{ $category->id }})" title="Add Subcategory">
                                <i class="fa-solid fa-folder-plus"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editCategory(@json($category))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleCategoryStatus({{ $category->id }})">
                                <i class="fa-solid {{ $category->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                    @foreach($category->children as $child)
                        <tr>
                            <td>
                                <div style="padding-left: 22px; color: var(--text-primary);">
                                    <span style="color: var(--text-muted); margin-right: 6px;">↳</span>{{ $child->name }}
                                </div>
                            </td>
                            <td>Subcategory</td>
                            <td>—</td>
                            <td>{{ $child->subcategory_materials_count }}</td>
                            <td>
                                <span class="badge-status {{ $child->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                    {{ $child->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editCategory(@json($child))'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleCategoryStatus({{ $child->id }})">
                                    <i class="fa-solid {{ $child->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="6">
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
                    <label class="form-label" for="category-parent">Parent Category</label>
                    <select id="category-parent" class="form-control-erp">
                        <option value="">None — this is a main category</option>
                        @foreach($mainCategories as $main)
                            <option value="{{ $main->id }}">{{ $main->code ? $main->code.' · ' : '' }}{{ $main->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required" for="category-name">Name</label>
                    <input type="text" id="category-name" class="form-control-erp" required maxlength="100" placeholder="e.g., Class F or Insulation Tape">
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
        document.getElementById('category-parent').value = '';
        openModal('category-modal');
    }

    function openAddSubcategoryModal(parentId) {
        document.getElementById('category-modal-title').innerText = 'Add Subcategory';
        document.getElementById('category-form').reset();
        document.getElementById('category-id').value = '';
        document.getElementById('category-parent').value = parentId ? String(parentId) : '';
        openModal('category-modal');
        if (!parentId) {
            document.getElementById('category-parent').focus();
        }
    }

    function editCategory(category) {
        const isSub = !!category.parent_id;
        document.getElementById('category-modal-title').innerText = isSub ? 'Edit Subcategory' : 'Edit Category';
        document.getElementById('category-id').value = category.id;
        document.getElementById('category-name').value = category.name;
        document.getElementById('category-parent').value = category.parent_id ? String(category.parent_id) : '';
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
                body: JSON.stringify({
                    name: document.getElementById('category-name').value,
                    parent_id: document.getElementById('category-parent').value || null
                })
            });
            const data = await res.json();
            if (res.ok) {
                closeModal('category-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const message = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data.message || 'Error saving category');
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

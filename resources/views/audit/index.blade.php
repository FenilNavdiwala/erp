@extends('layout.app')

@section('title', 'Audit Trail')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Immutable System Audit Trail</h1>
        <p class="page-subtitle">Complete chronological record of all system events, status changes, inventory movements, and user actions</p>
    </div>
</div>

<div class="erp-card">
    <div class="card-header-custom" style="margin-bottom: 16px;">
        <div class="card-title-custom">
            <i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i>
            Audit Log Entries
        </div>
        <form method="GET" action="{{ url('/audit-logs') }}" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <select name="module" class="form-control-erp" style="width: 200px; min-height: 38px;" onchange="this.form.submit()">
                <option value="">All Modules</option>
                <option value="auth" {{ request('module') === 'auth' ? 'selected' : '' }}>Authentication</option>
                <option value="motors" {{ request('module') === 'motors' ? 'selected' : '' }}>Motors</option>
                <option value="inventory" {{ request('module') === 'inventory' ? 'selected' : '' }}>Inventory</option>
                <option value="testing" {{ request('module') === 'testing' ? 'selected' : '' }}>Testing</option>
                <option value="dispatch" {{ request('module') === 'dispatch' ? 'selected' : '' }}>Dispatch</option>
                <option value="materials" {{ request('module') === 'materials' ? 'selected' : '' }}>Materials</option>
                <option value="users" {{ request('module') === 'users' ? 'selected' : '' }}>Users</option>
                <option value="roles" {{ request('module') === 'roles' ? 'selected' : '' }}>Roles</option>
            </select>
            @if(request()->filled('module'))
                <a href="{{ url('/audit-logs') }}" class="btn-erp btn-erp-secondary btn-erp-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Staff / User</th>
                    <th>IP Address</th>
                    <th>Record ID</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="mono" style="font-size: 0.8rem; white-space: nowrap;">
                            {{ $log->created_at->format('d/m/Y, H:i:s') }}
                        </td>
                        <td>
                            <span class="user-badge" style="background: #f1f5f9; color: var(--text-primary);">
                                {{ strtoupper($log->action) }}
                            </span>
                        </td>
                        <td>
                            <span class="user-badge" style="background: #eff6ff; color: var(--primary);">
                                {{ ucfirst($log->module) }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $log->user->name ?? 'System' }}</div>
                            @if($log->user?->email)
                                <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $log->user->email }}</div>
                            @endif
                        </td>
                        <td class="mono" style="font-size: 0.78rem;">{{ $log->ip_address ?? '—' }}</td>
                        <td class="mono">#{{ $log->record_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 28px 16px; color: var(--text-muted);">
                            No audit log entries found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->total() > 0)
        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--surface-border-subtle); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="font-size: 0.85rem; color: var(--text-muted);">
                Showing
                <strong style="color: var(--text-primary);">{{ $logs->firstItem() }}</strong>
                to
                <strong style="color: var(--text-primary);">{{ $logs->lastItem() }}</strong>
                of
                <strong style="color: var(--text-primary);">{{ $logs->total() }}</strong>
                records
            </div>

            @if($logs->hasPages())
                <ul class="pagination">
                    @if($logs->onFirstPage())
                        <li class="page-item disabled"><span class="page-link"><i class="fa-solid fa-angle-left"></i></span></li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $logs->previousPageUrl() }}" rel="prev">
                                <i class="fa-solid fa-angle-left"></i>
                            </a>
                        </li>
                    @endif

                    @foreach($logs->getUrlRange(1, $logs->lastPage()) as $page => $url)
                        @if($page == $logs->currentPage())
                            <li class="page-item active"><span class="page-link">{{ $page }}</span></li>
                        @else
                            <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach

                    @if($logs->hasMorePages())
                        <li class="page-item">
                            <a class="page-link" href="{{ $logs->nextPageUrl() }}" rel="next">
                                <i class="fa-solid fa-angle-right"></i>
                            </a>
                        </li>
                    @else
                        <li class="page-item disabled"><span class="page-link"><i class="fa-solid fa-angle-right"></i></span></li>
                    @endif
                </ul>
            @endif
        </div>
    @endif
</div>
@endsection

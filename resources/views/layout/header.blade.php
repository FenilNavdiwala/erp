<header class="erp-header">
    <div class="header-left">
        <button type="button" class="mobile-menu-toggle" id="mobileMenuBtn" aria-label="Open navigation" title="Menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="header-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="global-search-input" inputmode="search" enterkeyhint="search" autocomplete="off" placeholder="Scan / search Motor or Lot ID..." />
            <button type="button" class="header-cam-btn" onclick="openCameraScanner('global-search-input')" title="Scan with camera" aria-label="Scan barcode">
                <i class="fa-solid fa-camera"></i>
            </button>
        </div>
    </div>

    <div class="header-user">
        @auth
            @if(Auth::user()->isSuperAdmin())
                <form action="{{ route('organizations.switch') }}" method="POST" style="margin: 0;">
                    @csrf
                    <select name="organization_id" id="header-org-switcher" class="form-control-erp" onchange="this.form.submit()" title="Switch Active Organization" style="height: 32px; padding: 2px 10px; font-size: 0.78rem; min-width: 185px;">
                        <option value="" {{ empty($activeOrganizationId) ? 'selected' : '' }}>All Organizations</option>
                        @foreach($headerOrganizations ?? collect() as $org)
                            <option value="{{ $org->id }}" {{ (int) ($activeOrganizationId ?? 0) === (int) $org->id ? 'selected' : '' }}>
                                {{ $org->name }} ({{ $org->code }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @elseif(Auth::user()->organization)
                <span class="user-badge" style="background: #f1f5f9; color: var(--secondary); font-size: 0.72rem;" title="Assigned Organization">
                    <i class="fa-solid fa-building"></i> {{ Auth::user()->organization->code }}
                </span>
            @endif
            <span class="user-badge header-role-badge">{{ Auth::user()->role->display_name ?? 'User' }}</span>
            <div class="header-alerts">
                <a href="{{ route('alerts.index') }}" class="btn-erp btn-erp-secondary btn-erp-sm" title="Alerts">
                    <i class="fa-solid fa-bell"></i>
                    @if(($headerAlertCount ?? 0) > 0)
                        <span style="background:#dc2626;color:#fff;border-radius:999px;padding:0 6px;font-size:0.7rem;">{{ $headerAlertCount }}</span>
                    @endif
                </a>
            </div>
            <a href="{{ route('profile.edit') }}" class="header-user-link" title="Edit Profile">
                <div class="user-avatar">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="header-user-meta">
                    <span class="header-user-name">{{ Auth::user()->name }}</span>
                    <span class="header-user-email">{{ Auth::user()->email }}</span>
                </div>
            </a>

            <div class="header-actions">
                <a href="{{ route('profile.edit') }}" class="btn-erp btn-erp-secondary btn-erp-sm header-btn-profile" title="Profile">
                    <i class="fa-solid fa-user-gear"></i>
                    <span class="btn-label">Profile</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-erp btn-erp-secondary btn-erp-sm" title="Sign out">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span class="btn-label">Logout</span>
                    </button>
                </form>
            </div>
        @else
            <a href="{{ route('login') }}" class="btn-erp btn-erp-primary btn-erp-sm">Login</a>
        @endauth
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('global-search-input');
    if (searchInput) {
        searchInput.addEventListener('keydown', async (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = searchInput.value.trim();
                if (!code) return;
                try {
                    const res = await fetch(`{{ url('/api/barcode/lookup') }}/${encodeURIComponent(code)}`);
                    const data = await res.json();
                    if (res.ok && data.found) {
                        if (data.type === 'motor') {
                            window.location.href = data.links.view;
                        } else if (data.type === 'material_lot') {
                            window.location.href = `{{ url('/materials/issue') }}?lot_id=${data.data.id}`;
                        }
                    } else {
                        window.location.href = `{{ url('/motors') }}?search=${encodeURIComponent(code)}`;
                    }
                } catch (err) {
                    window.location.href = `{{ url('/motors') }}?search=${encodeURIComponent(code)}`;
                }
            }
        });
    }
});
</script>

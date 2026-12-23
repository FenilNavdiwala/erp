<aside class="erp-sidebar" id="erpSidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-info">
            <img src="{{ asset('logo.jpeg') }}" alt="Kranti Engineers Logo" />
            <div>
                <div class="brand-title">KRANTI</div>
                <div class="brand-sub">Workshop ERP</div>
            </div>
        </div>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close menu" title="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="sidebar-search-wrap">
        <div class="sidebar-search">
            <i class="fa-solid fa-magnifying-glass sidebar-search-icon"></i>
            <input type="text" id="sidebarSearchInput" class="sidebar-search-input" placeholder="Filter menu..." autocomplete="off" aria-label="Filter navigation menu">
            <button type="button" id="sidebarSearchClear" class="sidebar-search-clear" aria-label="Clear filter" title="Clear filter" style="display: none;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <nav class="sidebar-nav" id="sidebarNav">
        @php
            $user = Auth::user();
            $isSuperAdmin = $user && $user->isSuperAdmin();
            $isAdmin = $user && ($user->hasRole('admin') || $isSuperAdmin);
            $isSupervisor = $user && $user->hasRole('supervisor');
            $isStorekeeper = $user && $user->hasRole('storekeeper');
            $isTechnician = $user && $user->hasRole('technician');
            $isTesting = $user && $user->hasRole('testing');
            $isDispatch = $user && $user->hasRole('dispatch');
            $isManagement = $user && $user->hasRole('management');
            $can = function (string $permission) use ($user) {
                return !$user || $user->hasPermission($permission);
            };
            $canAny = function (array $permissions) use ($user) {
                return !$user || $user->hasAnyPermission($permissions);
            };

            $showWorkshopOps = $canAny(['motors.view', 'job_cards.view', 'motors.inward', 'motors.move', 'testing.record', 'finished_stock.scan', 'dispatch.record', 'rewinding_specs.view']);
            $showMatInward = $can('materials.inward');
            $showMatIssue = $can('materials.issue');
            $showMatReturn = $can('materials.return');
            $showStockAudit = $can('stock_reconciliation.manage');
            $showStockAdjust = $can('materials.adjust');
            $showInventoryHub = $canAny(['materials.view', 'materials.manage', 'materials.inward', 'materials.issue', 'materials.adjust', 'copper.view']);
            $showInventorySection = $showInventoryHub || $showMatInward || $showMatIssue || $showMatReturn || $showStockAudit || $showStockAdjust;

            $showCommercial = $isAdmin || $can('invoices.view') || $can('invoices.manage') || $can('purchase_orders.manage');
            $showAttendance = $canAny(['attendance.view', 'attendance.add', 'attendance.edit']);
            $showPayroll = $canAny(['payroll.view', 'payroll.add', 'payroll.edit']);
            $showWorkAssignments = $canAny(['work_assignments.view', 'work_assignments.add', 'work_assignments.edit']);
            $showHrPayroll = $showAttendance || $showPayroll || $showWorkAssignments;
            $showReports = $can('reports.view');
            $showAuditLogs = $can('audit_logs.view');

            $showMaterials = $canAny(['materials.manage', 'materials.view']);
            $showCategories = $canAny(['categories.manage', 'categories.view']);
            $showCopper = $canAny(['materials.manage', 'copper.view']);
            $showCustomers = $can('customers.view');
            $showSuppliers = $canAny(['suppliers.manage', 'suppliers.view']);
            $showLocations = $canAny(['locations.manage', 'locations.view']);
            $showProcesses = $canAny(['processes.manage', 'processes.view']);
            $showReasons = $canAny(['reasons.manage', 'reasons.view']);
            $showJobTypes = $can('motors.inward');
            $showTestConfigs = $canAny(['testing.configure', 'test_configs.view']);
            $showUsers = $canAny(['users.manage', 'users.view']);
            $showRoles = $canAny(['roles.manage', 'roles.view']);
            $showMasterData = $showMaterials || $showCategories || $showCopper || $showCustomers || $showSuppliers || $showLocations || $showProcesses || $showReasons || $showJobTypes || $showTestConfigs || $isSuperAdmin || $showUsers || $showRoles;

            $coreActive = request()->is('dashboard*') || request()->is('profile*');
            $workshopActive = request()->is('job-cards*') || request()->is('rewinding-specifications*') || request()->is('motors/inward') || request()->is('motors/movement') || request()->is('testing*') || request()->is('finished-stock*') || request()->is('dispatch*');
            $inventoryActive = request()->is('inventory*') || request()->is('materials/inward') || request()->is('materials/issue') || request()->is('materials/return') || request()->is('stock-reconciliation*') || request()->is('stock-adjustments*');
            $commercialActive = request()->is('quotations*') || request()->is('invoices*') || request()->is('purchase-orders*');
            $hrPayrollActive = request()->is('attendance*') || request()->is('payroll*') || request()->is('employee-advances*') || request()->is('work-assignments*');
            $analyticsActive = request()->is('reports*') || request()->is('audit-logs*');
            $masterActive = request()->is('materials') || request()->is('material-categories*') || request()->is('vendor-work-prices*') || request()->is('copper*') || request()->is('customers*') || request()->is('suppliers*') || request()->is('locations*') || request()->is('processes*') || request()->is('reasons*') || request()->is('job-types*') || request()->is('test-configs*') || request()->is('organizations*') || request()->is('users*') || request()->is('roles*');
        @endphp

        <div class="nav-group {{ $coreActive ? 'open has-active' : 'open' }}" data-group="core">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">Core</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <a href="{{ url('/dashboard') }}" class="nav-item {{ request()->is('dashboard*') ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span>
                </a>
                <a href="{{ route('profile.edit') }}" class="nav-item {{ request()->is('profile*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-gear"></i> <span>My Profile</span>
                </a>
            </div>
        </div>

        @if($showWorkshopOps)
        <div class="nav-group {{ $workshopActive ? 'open has-active' : 'open' }}" data-group="workshop">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">Workshop Operations</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($can('job_cards.view'))
                <a href="{{ url('/job-cards') }}" class="nav-item {{ request()->is('job-cards*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clipboard-list"></i> <span>Job Cards</span>
                </a>
                @endif

                @if($user && $user->canAccessRewindingSpecs())
                <a href="{{ route('rewinding-specs.index', ['lock' => 1]) }}" class="nav-item {{ request()->is('rewinding-specifications*') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-notch"></i> <span>Rewinding Specifications</span>
                </a>
                @endif

                @if($can('motors.inward'))
                <a href="{{ url('/motors/inward') }}" class="nav-item {{ request()->is('motors/inward') ? 'active' : '' }}">
                    <i class="fa-solid fa-truck-ramp-box"></i> <span>Motor Inward</span>
                </a>
                @endif

                @if($can('motors.move'))
                <a href="{{ url('/motors/movement') }}" class="nav-item {{ request()->is('motors/movement') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrows-split-up-and-left"></i> <span>Stage Movement</span>
                </a>
                @endif

                @if($can('testing.record'))
                <a href="{{ url('/testing') }}" class="nav-item {{ request()->is('testing*') ? 'active' : '' }}">
                    <i class="fa-solid fa-microscope"></i> <span>Tested Report</span>
                </a>
                @endif

                @if($can('finished_stock.scan'))
                <a href="{{ url('/finished-stock') }}" class="nav-item {{ request()->is('finished-stock*') ? 'active' : '' }}">
                    <i class="fa-solid fa-boxes-stacked"></i> <span>Finished Stock</span>
                </a>
                @endif

                @if($can('dispatch.record'))
                <a href="{{ url('/dispatch') }}" class="nav-item {{ request()->is('dispatch*') ? 'active' : '' }}">
                    <i class="fa-solid fa-truck-fast"></i> <span>Outward Dispatch</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showInventorySection)
        <div class="nav-group {{ $inventoryActive ? 'open has-active' : 'open' }}" data-group="inventory">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">Material Inventory</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($showInventoryHub)
                <a href="{{ url('/inventory') }}" class="nav-item {{ request()->is('inventory*') ? 'active' : '' }}">
                    <i class="fa-solid fa-warehouse"></i> <span>Stock Management</span>
                </a>
                @endif
                @if($showMatInward)
                <a href="{{ url('/materials/inward') }}" class="nav-item {{ request()->is('materials/inward') ? 'active' : '' }}">
                    <i class="fa-solid fa-dolly"></i> <span>Material Inward</span>
                </a>
                @endif
                @if($showMatIssue)
                <a href="{{ url('/materials/issue') }}" class="nav-item {{ request()->is('materials/issue') ? 'active' : '' }}">
                    <i class="fa-solid fa-hand-holding-hand"></i> <span>Issue to Job</span>
                </a>
                @endif
                @if($showMatReturn)
                <a href="{{ url('/materials/return') }}" class="nav-item {{ request()->is('materials/return') ? 'active' : '' }}">
                    <i class="fa-solid fa-rotate-left"></i> <span>Return from Job</span>
                </a>
                @endif
                @if($showStockAudit)
                <a href="{{ url('/stock-reconciliation') }}" class="nav-item {{ request()->is('stock-reconciliation*') ? 'active' : '' }}">
                    <i class="fa-solid fa-scale-balanced"></i> <span>Stock Audit</span>
                </a>
                @endif
                @if($showStockAdjust)
                <a href="{{ url('/stock-adjustments') }}" class="nav-item {{ request()->is('stock-adjustments*') ? 'active' : '' }}">
                    <i class="fa-solid fa-sliders"></i> <span>Stock Adjustment</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showCommercial)
        <div class="nav-group {{ $commercialActive ? 'open has-active' : 'open' }}" data-group="commercial">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">Commercial</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($isAdmin)
                <a href="{{ route('quotations.index') }}" class="nav-item {{ request()->is('quotations*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-signature"></i> <span>Quotations</span>
                </a>
                @endif
                @if($can('invoices.view') || $can('invoices.manage'))
                <a href="{{ route('invoices.index') }}" class="nav-item {{ request()->is('invoices*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice-dollar"></i> <span>Invoices</span>
                </a>
                @endif
                @if($can('purchase_orders.manage'))
                <a href="{{ route('purchase-orders.index') }}" class="nav-item {{ request()->is('purchase-orders*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-contract"></i> <span>Purchase Orders</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showHrPayroll)
        <div class="nav-group {{ $hrPayrollActive ? 'open has-active' : 'open' }}" data-group="hr-payroll">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">HR & Payroll</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($showAttendance)
                <a href="{{ url('/attendance') }}" class="nav-item {{ request()->is('attendance*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-check"></i> <span>Attendance & OT</span>
                </a>
                @endif
                @if($showWorkAssignments)
                <a href="{{ url('/work-assignments') }}" class="nav-item {{ request()->is('work-assignments*') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i> <span>Daily Work & Updates</span>
                </a>
                @endif
                @if($showPayroll)
                <a href="{{ url('/employee-advances') }}" class="nav-item {{ request()->is('employee-advances*') ? 'active' : '' }}">
                    <i class="fa-solid fa-hand-holding-dollar"></i> <span>Salary Advances</span>
                </a>
                <a href="{{ url('/payroll') }}" class="nav-item {{ request()->is('payroll*') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-check-dollar"></i> <span>Payroll Runs</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showReports || $showAuditLogs)
        <div class="nav-group {{ $analyticsActive ? 'open has-active' : 'open' }}" data-group="analytics">
            <button type="button" class="nav-group-toggle" aria-expanded="true">
                <span class="nav-group-label">Analytics & Audit</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($showReports)
                <a href="{{ url('/reports') }}" class="nav-item {{ request()->is('reports*') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie"></i> <span>Reports</span>
                </a>
                @endif
                @if($showAuditLogs)
                <a href="{{ url('/audit-logs') }}" class="nav-item {{ request()->is('audit-logs*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clock-rotate-left"></i> <span>Audit Trail</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showMasterData)
        <div class="nav-group {{ $masterActive ? 'open has-active' : '' }}" data-group="master">
            <button type="button" class="nav-group-toggle" aria-expanded="{{ $masterActive ? 'true' : 'false' }}">
                <span class="nav-group-label">Master Data</span>
                <i class="fa-solid fa-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                @if($showMaterials)
                <a href="{{ url('/materials') }}" class="nav-item {{ request()->is('materials') ? 'active' : '' }}">
                    <i class="fa-solid fa-cubes"></i> <span>Materials</span>
                </a>
                @endif
                @if($showCategories)
                <a href="{{ url('/material-categories') }}" class="nav-item {{ request()->is('material-categories*') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i> <span>Categories</span>
                </a>
                @endif
                @if($isAdmin)
                <a href="{{ route('vendor-work-prices.index') }}" class="nav-item {{ request()->is('vendor-work-prices*') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i> <span>Vendor Work Pre-list</span>
                </a>
                @endif
                @if($showCopper)
                <a href="{{ url('/copper') }}" class="nav-item {{ request()->is('copper*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ring"></i> <span>Copper Master</span>
                </a>
                @endif
                @if($showCustomers)
                <a href="{{ url('/customers') }}" class="nav-item {{ request()->is('customers*') ? 'active' : '' }}">
                    <i class="fa-solid fa-building-user"></i> <span>Customers</span>
                </a>
                @endif
                @if($showSuppliers)
                <a href="{{ url('/suppliers') }}" class="nav-item {{ request()->is('suppliers*') ? 'active' : '' }}">
                    <i class="fa-solid fa-truck-field"></i> <span>Suppliers</span>
                </a>
                @endif
                @if($showLocations)
                <a href="{{ url('/locations') }}" class="nav-item {{ request()->is('locations*') ? 'active' : '' }}">
                    <i class="fa-solid fa-warehouse"></i> <span>Workshop Bays</span>
                </a>
                @endif
                @if($showProcesses)
                <a href="{{ url('/processes') }}" class="nav-item {{ request()->is('processes*') ? 'active' : '' }}">
                    <i class="fa-solid fa-diagram-project"></i> <span>Process Stages</span>
                </a>
                @endif
                @if($showReasons)
                <a href="{{ url('/reasons') }}" class="nav-item {{ request()->is('reasons*') ? 'active' : '' }}">
                    <i class="fa-solid fa-tags"></i> <span>Reason Codes</span>
                </a>
                @endif
                @if($showJobTypes)
                <a href="{{ url('/job-types') }}" class="nav-item {{ request()->is('job-types*') ? 'active' : '' }}">
                    <i class="fa-solid fa-briefcase"></i> <span>Job Types</span>
                </a>
                @endif
                @if($showTestConfigs)
                <a href="{{ url('/test-configs') }}" class="nav-item {{ request()->is('test-configs*') ? 'active' : '' }}">
                    <i class="fa-solid fa-sliders"></i> <span>Test Configuration</span>
                </a>
                @endif
                @if($isSuperAdmin)
                <a href="{{ url('/organizations') }}" class="nav-item {{ request()->is('organizations*') ? 'active' : '' }}">
                    <i class="fa-solid fa-building"></i> <span>Organizations</span>
                </a>
                @endif
                @if($showUsers)
                <a href="{{ url('/users') }}" class="nav-item {{ request()->is('users*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users-gear"></i> <span>System Users</span>
                </a>
                @endif
                @if($showRoles)
                <a href="{{ url('/roles') }}" class="nav-item {{ request()->is('roles*') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved"></i> <span>Roles & Permissions</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        <div id="sidebarNoResults" class="sidebar-no-results" style="display: none;">
            <i class="fa-regular fa-folder-open"></i>
            <span>No matching menu items</span>
        </div>
    </nav>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'erp_sidebar_groups_v1';
    const groups = Array.from(document.querySelectorAll('#sidebarNav .nav-group'));
    let savedState = {};

    try {
        savedState = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
    } catch (e) {
        savedState = {};
    }

    function setGroupOpen(group, isOpen) {
        group.classList.toggle('open', isOpen);
        const btn = group.querySelector('.nav-group-toggle');
        if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    groups.forEach(function (group) {
        const key = group.getAttribute('data-group');
        const hasActive = group.classList.contains('has-active');
        if (hasActive) {
            setGroupOpen(group, true);
        } else if (key && Object.prototype.hasOwnProperty.call(savedState, key)) {
            setGroupOpen(group, !!savedState[key]);
        }

        const toggle = group.querySelector('.nav-group-toggle');
        if (toggle) {
            toggle.addEventListener('click', function () {
                const nextOpen = !group.classList.contains('open');
                setGroupOpen(group, nextOpen);
                if (key) {
                    savedState[key] = nextOpen;
                    try {
                        localStorage.setItem(storageKey, JSON.stringify(savedState));
                    } catch (e) {}
                }
            });
        }
    });

    const searchInput = document.getElementById('sidebarSearchInput');
    const clearBtn = document.getElementById('sidebarSearchClear');
    const noResults = document.getElementById('sidebarNoResults');

    function applyFilter(rawQuery) {
        const q = (rawQuery || '').trim().toLowerCase();
        if (clearBtn) clearBtn.style.display = q ? 'inline-flex' : 'none';

        let totalVisible = 0;
        groups.forEach(function (group) {
            const items = Array.from(group.querySelectorAll('.nav-item'));
            let groupMatches = 0;

            items.forEach(function (item) {
                const text = (item.textContent || '').toLowerCase();
                const matched = !q || text.includes(q);
                item.style.display = matched ? '' : 'none';
                if (matched) groupMatches++;
            });

            if (q) {
                group.style.display = groupMatches > 0 ? '' : 'none';
                if (groupMatches > 0) setGroupOpen(group, true);
            } else {
                group.style.display = '';
                const key = group.getAttribute('data-group');
                const hasActive = group.classList.contains('has-active');
                if (hasActive) {
                    setGroupOpen(group, true);
                } else if (key && Object.prototype.hasOwnProperty.call(savedState, key)) {
                    setGroupOpen(group, !!savedState[key]);
                } else {
                    setGroupOpen(group, key !== 'master');
                }
            }

            totalVisible += groupMatches;
        });

        if (noResults) {
            noResults.style.display = q && totalVisible === 0 ? 'flex' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            applyFilter(searchInput.value);
        });
    }

    if (clearBtn && searchInput) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            applyFilter('');
            searchInput.focus();
        });
    }
});
</script>

@extends('layout.app')

@section('title', 'Management Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Workshop Management Dashboard</h1>
            <p class="page-subtitle">Real-time overview of motor repair status, material stock, and workshop activity</p>
        </div>
    </div>

    <!-- Large Action Tiles -->
    @php
        $user = Auth::user();
        $canMotorInward = $user?->hasPermission('motors.inward') ?? false;
        $canViewMotors = $user?->hasPermission('motors.view') ?? false;
        $canJobCards = $user?->hasPermission('job_cards.view') ?? false;
        $canQuotations = $user?->hasAnyPermission(['quotations.view', 'quotations.manage']) ?? false;
        $canMaterialInward = $user?->hasPermission('materials.inward') ?? false;
        $canIssue = $user?->hasPermission('materials.issue') ?? false;
        $canReturn = $user?->hasPermission('materials.return') ?? false;
        $canMove = $user?->hasPermission('motors.move') ?? false;
        $canTest = $user?->hasPermission('testing.record') ?? false;
        $canDispatch = $user?->hasPermission('dispatch.record') ?? false;
        $canViewStock =
            $user?->hasAnyPermission([
                'materials.manage',
                'materials.view',
                'materials.inward',
                'materials.issue',
                'copper.view',
            ]) ?? false;
    @endphp
    <div class="erp-action-tiles">
        @if ($canMotorInward)
            <a href="{{ url('/motors/inward') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #2563eb; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-truck-ramp-box" style="font-size: 1.6rem;"></i>
                <span>MOTOR INWARD</span>
            </a>
        @endif
        @if ($canJobCards)
            <a href="{{ url('/job-cards') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #4f46e5; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-clipboard-list" style="font-size: 1.6rem;"></i>
                <span>JOB CARDS</span>
            </a>
        @endif
        @if ($canIssue)
            <a href="{{ url('/materials/issue') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #d97706; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(217, 119, 6, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-hand-holding-hand" style="font-size: 1.6rem;"></i>
                <span>ISSUE MATERIAL</span>
            </a>
        @endif
        @if ($canReturn)
            <a href="{{ url('/materials/return') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #0d9488; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(13, 148, 136, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-rotate-left" style="font-size: 1.6rem;"></i>
                <span>RETURN MATERIAL</span>
            </a>
        @endif
        @if ($canMove)
            <a href="{{ url('/motors/movement') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #7c3aed; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(124, 58, 237, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-arrows-split-up-and-left" style="font-size: 1.6rem;"></i>
                <span>STAGE MOVE</span>
            </a>
        @endif
        @if ($canTest)
            <a href="{{ url('/testing') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #0284c7; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(2, 132, 199, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-microscope" style="font-size: 1.6rem;"></i>
                <span>TESTING BAY</span>
            </a>
        @endif
        @if ($canDispatch)
            <a href="{{ url('/dispatch') }}"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 18px 12px; background: #059669; color: white; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.82rem; gap: 8px; box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.2); transition: transform 0.15s ease;"
                onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fa-solid fa-truck-fast" style="font-size: 1.6rem;"></i>
                <span>OUTWARD DISPATCH</span>
            </a>
        @endif
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        @if ($canViewMotors)
            <div class="kpi-card blue">
                <div class="kpi-icon blue"><i class="fa-solid fa-industry"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['total_in_workshop'] }}</div>
                    <div class="kpi-label">Motors in Workshop</div>
                </div>
            </div>
            @if ($canJobCards)
                <a href="{{ url('/job-cards') }}" class="kpi-card purple" style="text-decoration: none; color: inherit;">
                    <div class="kpi-icon purple"><i class="fa-solid fa-clipboard-list"></i></div>
                    <div>
                        <div class="kpi-value">{{ $stats['active_job_cards'] ?? 0 }}</div>
                        <div class="kpi-label">Job Card</div>
                    </div>
                </a>
            @endif

            @if ($canQuotations)
                <a href="{{ route('quotations.index') }}" class="kpi-card cyan"
                    style="text-decoration: none; color: inherit;">
                    <div class="kpi-icon cyan"><i class="fa-solid fa-file-signature"></i></div>
                    <div>
                        <div class="kpi-value">{{ $stats['total_quotations'] ?? 0 }}</div>
                        <div class="kpi-label">Quotation</div>
                    </div>
                </a>
            @endif

            @if ($canJobCards)
                <a href="{{ url('/job-cards') }}" class="kpi-card amber"
                    style="text-decoration: none; color: inherit;">
                    <div class="kpi-icon amber"><i class="fa-solid fa-sliders"></i></div>
                    <div>
                        <div class="kpi-value">{{ $stats['pre_rewinding_process'] ?? 0 }}</div>
                        <div class="kpi-label">Pre Rewinding Process</div>
                    </div>
                </a>
            @endif
            <div class="kpi-card amber">
                <div class="kpi-icon amber"><i class="fa-solid fa-rotate"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['under_rewinding'] }}</div>
                    <div class="kpi-label">Under Rewinding</div>
                </div>
            </div>

            <div class="kpi-card purple">
                <div class="kpi-icon purple"><i class="fa-solid fa-gears"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['under_mechanical'] }}</div>
                    <div class="kpi-label">Mechanical & Machining</div>
                </div>
            </div>

            @if ($canJobCards)
                <a href="{{ url('/job-cards') }}" class="kpi-card blue"
                    style="text-decoration: none; color: inherit;">
                    <div class="kpi-icon blue"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                    <div>
                        <div class="kpi-value">{{ $stats['final_assembly'] ?? 0 }}</div>
                        <div class="kpi-label">Final Assembly</div>
                    </div>
                </a>
            @endif

            <div class="kpi-card cyan">
                <div class="kpi-icon cyan"><i class="fa-solid fa-microscope"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['in_testing'] }}</div>
                    <div class="kpi-label">In Testing / Quality</div>
                </div>
            </div>

            <div class="kpi-card emerald">
                <div class="kpi-icon emerald"><i class="fa-solid fa-boxes-packing"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['finished'] }}</div>
                    <div class="kpi-label">Finished Stock</div>
                </div>
            </div>

            <div class="kpi-card emerald">
                <div class="kpi-icon emerald"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['ready_for_dispatch'] }}</div>
                    <div class="kpi-label">Ready for Dispatch</div>
                </div>
            </div>
        @endif

        @if ($canMotorInward)
            <div class="kpi-card rose">
                <div class="kpi-icon rose"><i class="fa-solid fa-truck-ramp-box"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['today_inward'] }}</div>
                    <div class="kpi-label">Today's Inward</div>
                </div>
            </div>
        @endif

        @if ($canDispatch)
            <div class="kpi-card blue">
                <div class="kpi-icon blue"><i class="fa-solid fa-truck-fast"></i></div>
                <div>
                    <div class="kpi-value">{{ $stats['today_dispatch'] }}</div>
                    <div class="kpi-label">Today's Dispatch</div>
                </div>
            </div>
        @endif
    </div>

    @if ($canMaterialInward)
        <!-- Material Inward Section (standalone) -->
        <div class="erp-card" style="margin-top: 20px;">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <i class="fa-solid fa-boxes-stacked" style="color: #c2410c;"></i>
                    Material Inward
                </div>
                <a href="{{ url('/materials/inward') }}" class="btn-erp btn-erp-primary btn-erp-sm">
                    <i class="fa-solid fa-plus"></i> New Material Inward
                </a>
            </div>

            <div class="kpi-grid" style="margin-bottom: 16px;">
                <div class="kpi-card amber">
                    <div class="kpi-icon amber"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <div>
                        <div class="kpi-value">{{ $stats['today_material_inward'] ?? 0 }}</div>
                        <div class="kpi-label">Today's Material Inward</div>
                    </div>
                </div>
                <div class="kpi-card rose">
                    <div class="kpi-icon rose"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div>
                        <div class="kpi-value">{{ count($lowStock) }}</div>
                        <div class="kpi-label">Items Below Reorder</div>
                    </div>
                </div>
                <div class="kpi-card blue">
                    <div class="kpi-icon blue"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <div>
                        <div class="kpi-value">{{ count($recentMaterialInwards) }}</div>
                        <div class="kpi-label">Recent Inward Shown</div>
                    </div>
                </div>
            </div>

            @if (count($recentMaterialInwards) > 0)
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Txn</th>
                                <th>Material</th>
                                <th>Lot</th>
                                <th>Qty</th>
                                <th>Received By</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentMaterialInwards as $mi)
                                <tr>
                                    <td class="mono" style="font-size: 0.78rem;">{{ $mi['transaction_id'] }}</td>
                                    <td>
                                        <div style="font-weight: 600; font-size: 0.82rem;">{{ $mi['material'] }}</div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $mi['code'] }}
                                        </div>
                                    </td>
                                    <td class="mono" style="font-size: 0.78rem;">{{ $mi['lot'] }}</td>
                                    <td class="mono" style="font-weight: 600;">
                                        {{ number_format($mi['quantity'], 2) }} {{ $mi['unit'] }}
                                    </td>
                                    <td style="font-size: 0.82rem;">{{ $mi['by'] }}</td>
                                    <td style="font-size: 0.78rem; color: var(--text-secondary);">{{ $mi['at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 28px 16px; color: var(--text-muted);">
                    <i class="fa-solid fa-box-open" style="font-size: 2rem; margin-bottom: 10px; color: #cbd5e1;"></i>
                    <p style="font-size: 0.85rem; margin-bottom: 10px;">No material inward recorded yet.</p>
                    <a href="{{ url('/materials/inward') }}" class="btn-erp btn-erp-primary btn-erp-sm">
                        Receive First Material Lot
                    </a>
                </div>
            @endif
        </div>
    @endif
    <!-- Two Column Dashboard Grid -->
    <div class="erp-dashboard-split">
        <!-- Pending Jobs by Age -->
        @if ($canViewMotors)
            <div class="erp-card">
                <div class="card-header-custom">
                    <div class="card-title-custom">
                        <i class="fa-solid fa-clock-rotate-left" style="color: var(--warning);"></i>
                        Active Motor Jobs by Age
                    </div>
                    {{-- <a href="{{ url('/motors') }}" class="btn-erp btn-erp-secondary btn-erp-sm">View All Motors</a> --}}
                </div>

                @if (count($pendingJobs) > 0)
                    <div class="table-responsive">
                        <table class="erp-table">
                            <thead>
                                <tr>
                                    <th>Motor ID</th>
                                    <th>Customer</th>
                                    <th>Make / Rating</th>
                                    <th>Stage</th>
                                    <th>Location</th>
                                    <th>Pending</th>
                                    {{-- <th>Action</th> --}}
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingJobs as $job)
                                    <tr>
                                        <td class="mono">
                                            <strong>{{ $job['motor_id'] }}</strong>
                                        </td>
                                        <td>{{ $job['customer'] ?? 'Unknown' }}</td>
                                        <td>{{ $job['make'] }} • {{ $job['rating'] }}</td>
                                        <td>
                                            <span class="badge-status status-{{ $job['status'] }}">
                                                {{ str_replace('_', ' ', $job['status']) }}
                                            </span>
                                        </td>
                                        <td>{{ $job['location'] }}</td>
                                        <td>
                                            <span
                                                style="font-weight: 600; color: {{ !empty($job['overdue']) ? 'var(--danger)' : 'var(--text-secondary)' }};">
                                                {{ $job['days_pending'] }} {{ Str::plural('day', $job['days_pending']) }}
                                                @if (!empty($job['promised_date']))
                                                    <br><span style="font-size:0.75rem;">Due
                                                        {{ $job['promised_date'] }}</span>
                                                @endif
                                            </span>
                                        </td>
                                        {{-- <td>
                                    <a href="{{ url('/motors/' . $job['motor_id']) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
                                        <i class="fa-regular fa-eye"></i> View
                                    </a>
                                </td> --}}
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="text-align: center; padding: 36px 20px; color: var(--text-muted);">
                        <i class="fa-solid fa-clipboard-check"
                            style="font-size: 2.5rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                        <p>No active pending motor jobs in the workshop right now.</p>
                        @if ($canMotorInward)
                            <a href="{{ url('/motors/inward') }}" class="btn-erp btn-erp-primary btn-erp-sm"
                                style="margin-top: 12px;">
                                Inward First Motor
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- Right Side: Copper Stock Breakdown & Low Stock Alerts (inventory roles only) -->
        @if ($canViewStock)
            <div>
                <!-- Copper Stock -->
                <div class="erp-card">
                    <div class="card-header-custom">
                        <div class="card-title-custom">
                            <i class="fa-solid fa-ring" style="color: #b45309;"></i>
                            Copper Stock by SWG
                        </div>
                        <a href="{{ url('/materials?category=copper') }}"
                            class="btn-erp btn-erp-secondary btn-erp-sm">Store</a>
                    </div>

                    @if (count($copperStock) > 0)
                        @php
                            $maxCopperStock = max(array_column($copperStock, 'stock') ?: [0]);
                        @endphp
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            @foreach ($copperStock as $cop)
                                @php
                                    $stock = (float) ($cop['stock'] ?? 0);
                                    $reorder = (float) ($cop['reorder'] ?? 0);
                                    $minStock = (float) ($cop['min_stock'] ?? 0);
                                    $maxStock = (float) ($cop['max_stock'] ?? 0);

                                    $threshold = $reorder > 0 ? $reorder : $minStock;
                                    $capacity = match (true) {
                                        $maxStock > 0 => $maxStock,
                                        $reorder > 0 => $reorder * 2,
                                        $minStock > 0 => $minStock * 2,
                                        default => max($maxCopperStock, 1),
                                    };

                                    $percentage = $stock <= 0
                                        ? 0
                                        : round(min(100, max(2, ($stock / $capacity) * 100)), 2);
                                    $isLow = $stock <= 0 || ($threshold > 0 && $stock <= $threshold);
                                    $barColor = $isLow ? 'var(--danger)' : 'var(--primary)';
                                @endphp
                                <div>
                                    <div
                                        style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;">
                                        <span>SWG {{ $cop['swg'] }}</span>
                                        <span
                                            style="font-family: 'JetBrains Mono', monospace;">{{ number_format($stock, 2) }}
                                            {{ $cop['unit'] }}</span>
                                    </div>
                                    <div style="background: #e2e8f0; height: 8px; border-radius: 999px; overflow: hidden;">
                                        <div
                                            style="background: {{ $barColor }}; width: {{ $percentage }}%; height: 100%; border-radius: 999px;">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p style="color: var(--text-muted); font-size: 0.85rem;">No copper master items recorded.</p>
                    @endif
                </div>

                <!-- Low Stock Alerts -->
                <div class="erp-card">
                    <div class="card-header-custom">
                        <div class="card-title-custom">
                            <i class="fa-solid fa-triangle-exclamation" style="color: var(--danger);"></i>
                            Low Stock Alerts
                        </div>
                    </div>

                    @if (count($lowStock) > 0)
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            @foreach ($lowStock as $ls)
                                <div
                                    style="padding: 10px; border-radius: 8px; background: #fff5f5; border: 1px solid #fed7d7; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <div style="font-weight: 600; font-size: 0.85rem; color: #9b2c2c;">
                                            {{ $ls['name'] }}</div>
                                        <div style="font-size: 0.75rem; color: #742a2a;">Reorder at:
                                            {{ $ls['reorder_level'] }} {{ $ls['unit'] }}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <span
                                            style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: var(--danger); font-size: 0.9rem;">
                                            {{ number_format($ls['current_stock'], 2) }} {{ $ls['unit'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            style="color: var(--success); font-size: 0.85rem; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-circle-check"></i> All materials are above reorder thresholds.
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

@endsection

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — Kranti Engineers</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 10px; color: #0f172a; margin: 0; padding: 0; }
        h1 { font-size: 15px; margin: 0 0 4px; color: #0f4c81; }
        .meta { color: #64748b; margin-bottom: 12px; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-size: 9px; text-transform: uppercase; font-weight: 700; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <h1>Kranti Engineers — {{ $title }}</h1>
    <div class="meta">Period: {{ $fromDate }} to {{ $toDate }} &bull; Generated: {{ now()->format('d/m/Y H:i') }}</div>

    @if($reportType === 'motor_stock')
        <table>
            <thead><tr><th>Motor ID</th><th>Customer</th><th>Make</th><th>HP / kW</th><th>Status</th><th>Location</th><th>Days</th></tr></thead>
            <tbody>
                @forelse(($data['motors'] ?? []) as $m)
                    <tr>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td>{{ $m->customer?->name ?? '—' }}</td>
                        <td>{{ $m->make }} {{ $m->model }}</td>
                        <td>{{ $m->rating_hp ? $m->rating_hp . ' HP' : ($m->rating_kw ? $m->rating_kw . ' kW' : '—') }}</td>
                        <td>{{ $m->status }}</td>
                        <td>{{ $m->location?->name ?? 'Unassigned' }}</td>
                        <td>{{ $m->received_date ? (int) now()->diffInDays($m->received_date) : 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'copper_stock')
        <table>
            <thead><tr><th>SWG</th><th>Name</th><th>Inward</th><th>Issued</th><th>Returned</th><th>Current</th><th>Status</th></tr></thead>
            <tbody>
                @forelse(($data['copper'] ?? []) as $c)
                    <tr>
                        <td class="mono">{{ $c['swg_gauge'] }}</td>
                        <td>{{ $c['name'] }}</td>
                        <td class="mono">{{ number_format($c['inward_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['issued_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['returned_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['current_stock'], 3) }}</td>
                        <td>{{ $c['status'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'daily_inward')
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>ID / Lot</th><th>Customer / Supplier</th><th>Item Details</th><th>Qty / Specs</th><th>Received By</th></tr></thead>
            <tbody>
                @foreach(($data['motors'] ?? []) as $m)
                    <tr>
                        <td>{{ $m->received_date?->format('d/m/Y H:i') }}</td>
                        <td>Motor</td>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td>{{ $m->customer?->name ?? '—' }}</td>
                        <td>{{ $m->make }} {{ $m->model }}</td>
                        <td>{{ $m->rating_hp }} HP / {{ $m->job_type }}</td>
                        <td>{{ $m->receiver?->name ?? '—' }}</td>
                    </tr>
                @endforeach
                @foreach(($data['materials'] ?? []) as $l)
                    <tr>
                        <td>{{ $l->inward_date?->format('d/m/Y H:i') }}</td>
                        <td>Material Lot</td>
                        <td class="mono">{{ $l->lot_number }}</td>
                        <td>{{ $l->supplier?->name ?? 'Direct' }}</td>
                        <td>{{ $l->material?->name ?? '—' }}</td>
                        <td>{{ $l->opening_weight }} {{ $l->material?->unit }}</td>
                        <td>{{ $l->receiver?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'daily_dispatch')
        <table>
            <thead><tr><th>Date</th><th>Dispatch ID</th><th>Motor</th><th>Customer</th><th>Challan</th><th>By</th></tr></thead>
            <tbody>
                @forelse(($data['dispatches'] ?? []) as $d)
                    <tr>
                        <td>{{ $d->dispatched_at?->format('d/m/Y H:i') }}</td>
                        <td class="mono">{{ $d->dispatch_id }}</td>
                        <td class="mono">{{ $d->motor?->motor_id }}</td>
                        <td>{{ $d->customer?->name }}</td>
                        <td>{{ $d->challan_number }}</td>
                        <td>{{ $d->dispatcher?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'motor_pending')
        <table>
            <thead><tr><th>Motor ID</th><th>Job ID</th><th>Customer</th><th>Make / Model</th><th>Stage</th><th>Bay</th><th>Days in Shop</th></tr></thead>
            <tbody>
                @forelse(($data['motors'] ?? []) as $m)
                    <tr>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td class="mono">{{ $m->jobCard?->job_id ?? '—' }}</td>
                        <td>{{ $m->customer?->name ?? '—' }}</td>
                        <td>{{ $m->make }} {{ $m->model }}</td>
                        <td>{{ $m->status }}</td>
                        <td>{{ $m->location?->name ?? 'Unassigned' }}</td>
                        <td>{{ $m->received_date ? (int) now()->diffInDays($m->received_date) : 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'material_stock')
        <table>
            <thead><tr><th>Material</th><th>Category</th><th>SWG / Spec</th><th>Current Stock</th><th>Unit</th><th>Reorder Level</th><th>Deficit</th><th>Health</th></tr></thead>
            <tbody>
                @forelse(($data['materials'] ?? []) as $mat)
                    <tr>
                        <td>{{ $mat->name }}</td>
                        <td>{{ $mat->category }}</td>
                        <td>{{ $mat->swg_gauge ?? $mat->specification ?? '—' }}</td>
                        <td class="mono">{{ number_format((float) $mat->current_stock, 3) }}</td>
                        <td>{{ $mat->unit }}</td>
                        <td class="mono">{{ number_format((float) $mat->reorder_level, 3) }}</td>
                        <td class="mono">{{ number_format((float) $mat->deficit, 3) }}</td>
                        <td>{{ $mat->health }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif(in_array($reportType, ['motor_consumption', 'material_consumption'], true))
        <table>
            <thead><tr><th>Motor</th><th>Material</th><th>Lot</th><th>Issued</th><th>Returned</th><th>Consumed</th></tr></thead>
            <tbody>
                @forelse(($data['rows'] ?? []) as $r)
                    <tr>
                        <td class="mono">{{ $r['motor_id'] }}</td>
                        <td>{{ $r['material'] }}</td>
                        <td class="mono">{{ $r['lot'] }}</td>
                        <td class="mono">{{ number_format($r['issued'], 3) }}</td>
                        <td class="mono">{{ number_format($r['returned'], 3) }}</td>
                        <td class="mono"><strong>{{ number_format($r['consumed'], 3) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'technician_work')
        <table>
            <thead><tr><th>Technician</th><th>Job Card</th><th>Motor</th><th>Process Stage</th><th>Status</th><th>Completed At</th></tr></thead>
            <tbody>
                @forelse(($data['activities'] ?? []) as $act)
                    <tr>
                        <td>{{ $act->technician?->name ?? '—' }}</td>
                        <td class="mono">{{ $act->jobCard?->job_id ?? '—' }}</td>
                        <td class="mono">{{ $act->jobCard?->motor?->motor_id ?? '—' }}</td>
                        <td>{{ $act->process?->name ?? '—' }}</td>
                        <td>{{ strtoupper($act->status) }}</td>
                        <td>{{ $act->completed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'rework_report')
        <table>
            <thead><tr><th>Date</th><th>Motor ID</th><th>Customer</th><th>Record Type</th><th>Result / Movement</th><th>Reason / Remarks</th></tr></thead>
            <tbody>
                @forelse(($data['rework_motors'] ?? []) as $rw)
                    <tr>
                        <td>{{ $rw->moved_at?->format('d/m/Y H:i') ?? $rw->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="mono">{{ $rw->motor?->motor_id ?? '—' }}</td>
                        <td>{{ $rw->motor?->customer?->name ?? '—' }}</td>
                        <td>Motor Movement</td>
                        <td>{{ $rw->from_status }} → {{ $rw->to_status }}</td>
                        <td>{{ $rw->reason?->name ?? $rw->remarks ?? '—' }}</td>
                    </tr>
                @endforeach
                @foreach(($data['test_failures'] ?? []) as $failure)
                    <tr>
                        <td>{{ $failure->tested_at?->format('d/m/Y H:i') ?? $failure->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="mono">{{ $failure->motor?->motor_id ?? '—' }}</td>
                        <td>{{ $failure->motor?->customer?->name ?? '—' }}</td>
                        <td>Test Failure</td>
                        <td>{{ strtoupper($failure->result) }}</td>
                        <td>{{ $failure->remarks ?? '—' }}</td>
                    </tr>
                @endforeach
                @if(empty($data['rework_motors']) && empty($data['test_failures']))
                    <tr><td colspan="6">No records found.</td></tr>
                @endif
            </tbody>
        </table>
    @elseif($reportType === 'low_stock')
        <table>
            <thead><tr><th>Material</th><th>Category</th><th>Stock</th><th>Reorder</th><th>Deficit</th></tr></thead>
            <tbody>
                @forelse(($data['low_materials'] ?? []) as $lm)
                    <tr>
                        <td>{{ $lm->name }}</td>
                        <td>{{ $lm->category }}</td>
                        <td class="mono">{{ number_format($lm->current_stock, 3) }} {{ $lm->unit }}</td>
                        <td class="mono">{{ number_format($lm->reorder_level, 3) }}</td>
                        <td class="mono">{{ number_format($lm->deficit, 3) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'stock_adjustment')
        <table>
            <thead><tr><th>Date</th><th>Material</th><th>Lot</th><th>Type</th><th>Quantity</th><th>Reason / Remarks</th><th>By</th></tr></thead>
            <tbody>
                @forelse(($data['adjustments'] ?? []) as $adj)
                    <tr>
                        <td>{{ $adj->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $adj->material?->name ?? '—' }}</td>
                        <td class="mono">{{ $adj->lot?->lot_number ?? '—' }}</td>
                        <td>{{ strtoupper($adj->type) }}</td>
                        <td class="mono">{{ number_format((float) $adj->quantity, 3) }}</td>
                        <td>{{ $adj->remarks ?? '—' }}</td>
                        <td>{{ $adj->performer?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($reportType === 'completed_not_dispatched')
        <table>
            <thead><tr><th>Motor</th><th>Customer</th><th>Status</th><th>Location</th><th>Days Waiting</th></tr></thead>
            <tbody>
                @forelse(($data['motors'] ?? []) as $m)
                    <tr>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td>{{ $m->customer?->name }}</td>
                        <td>{{ $m->status }}</td>
                        <td>{{ $m->location?->name }}</td>
                        <td>{{ (int) now()->diffInDays($m->updated_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>

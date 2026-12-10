<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — Kranti Engineers</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0f172a; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #64748b; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        .mono { font-family: Consolas, monospace; }
        .actions { margin-bottom: 16px; }
        .btn { display: inline-block; padding: 8px 14px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-size: 13px; }
        @media print {
            .actions { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="actions">
        <button class="btn" onclick="window.print()">Print / Save as PDF</button>
        <a class="btn" href="{{ url('/reports?type=' . $reportType . '&from_date=' . $fromDate . '&to_date=' . $toDate) }}" style="background:#64748b;">Back</a>
    </div>

    <h1>Kranti Engineers — {{ $title }}</h1>
    <div class="meta">Period: {{ $fromDate }} to {{ $toDate }} • Generated: {{ now()->format('d/m/Y H:i') }}</div>

    @if($reportType === 'motor_stock')
        <table>
            <thead><tr><th>Motor ID</th><th>Customer</th><th>Make</th><th>Status</th><th>Location</th><th>Days</th></tr></thead>
            <tbody>
                @foreach(($data['motors'] ?? []) as $m)
                    <tr>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td>{{ $m->customer?->name }}</td>
                        <td>{{ $m->make }}</td>
                        <td>{{ $m->status }}</td>
                        <td>{{ $m->location?->name }}</td>
                        <td>{{ (int) now()->diffInDays($m->received_date) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'copper_stock')
        <table>
            <thead><tr><th>SWG</th><th>Name</th><th>Inward</th><th>Issued</th><th>Returned</th><th>Current</th><th>Status</th></tr></thead>
            <tbody>
                @foreach(($data['copper'] ?? []) as $c)
                    <tr>
                        <td class="mono">{{ $c['swg_gauge'] }}</td>
                        <td>{{ $c['name'] }}</td>
                        <td class="mono">{{ number_format($c['inward_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['issued_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['returned_total'], 3) }}</td>
                        <td class="mono">{{ number_format($c['current_stock'], 3) }}</td>
                        <td>{{ $c['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'daily_dispatch')
        <table>
            <thead><tr><th>Date</th><th>Dispatch ID</th><th>Motor</th><th>Customer</th><th>Challan</th><th>By</th></tr></thead>
            <tbody>
                @foreach(($data['dispatches'] ?? []) as $d)
                    <tr>
                        <td>{{ $d->dispatched_at?->format('d/m/Y H:i') }}</td>
                        <td class="mono">{{ $d->dispatch_id }}</td>
                        <td class="mono">{{ $d->motor?->motor_id }}</td>
                        <td>{{ $d->customer?->name }}</td>
                        <td>{{ $d->challan_number }}</td>
                        <td>{{ $d->dispatcher?->name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'motor_consumption')
        <table>
            <thead><tr><th>Motor</th><th>Material</th><th>Lot</th><th>Issued</th><th>Returned</th><th>Consumed</th></tr></thead>
            <tbody>
                @foreach(($data['rows'] ?? []) as $r)
                    <tr>
                        <td class="mono">{{ $r['motor_id'] }}</td>
                        <td>{{ $r['material'] }}</td>
                        <td class="mono">{{ $r['lot'] }}</td>
                        <td class="mono">{{ number_format($r['issued'], 3) }}</td>
                        <td class="mono">{{ number_format($r['returned'], 3) }}</td>
                        <td class="mono"><strong>{{ number_format($r['consumed'], 3) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'low_stock')
        <table>
            <thead><tr><th>Material</th><th>Category</th><th>Stock</th><th>Reorder</th><th>Deficit</th></tr></thead>
            <tbody>
                @foreach(($data['low_materials'] ?? []) as $lm)
                    <tr>
                        <td>{{ $lm->name }}</td>
                        <td>{{ $lm->category }}</td>
                        <td class="mono">{{ number_format($lm->current_stock, 3) }} {{ $lm->unit }}</td>
                        <td class="mono">{{ number_format($lm->reorder_level, 3) }}</td>
                        <td class="mono">{{ number_format($lm->deficit, 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'completed_not_dispatched')
        <table>
            <thead><tr><th>Motor</th><th>Customer</th><th>Status</th><th>Location</th><th>Days Waiting</th></tr></thead>
            <tbody>
                @foreach(($data['motors'] ?? []) as $m)
                    <tr>
                        <td class="mono">{{ $m->motor_id }}</td>
                        <td>{{ $m->customer?->name }}</td>
                        <td>{{ $m->status }}</td>
                        <td>{{ $m->location?->name }}</td>
                        <td>{{ (int) now()->diffInDays($m->updated_at) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Open this report type on screen for full detail, or use CSV export. Print view covers the primary workshop registers.</p>
        <p>Report key: <strong>{{ $reportType }}</strong></p>
    @endif
</body>
</html>

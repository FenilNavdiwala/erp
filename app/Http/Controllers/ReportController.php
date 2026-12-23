<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\ProcessActivity;
use App\Models\StockTransaction;
use App\Models\TestRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORT_TYPES = [
        'motor_stock',
        'copper_stock',
        'daily_inward',
        'daily_dispatch',
        'motor_pending',
        'material_stock',
        'motor_consumption',
        'material_consumption',
        'technician_work',
        'rework_report',
        'low_stock',
        'stock_adjustment',
        'completed_not_dispatched',
    ];

    public function index(Request $request): View
    {
        $reportType = $this->validatedReportType($request);
        $fromDate = $request->get('from_date', date('Y-m-d', strtotime('-30 days')));
        $toDate = $request->get('to_date', date('Y-m-d'));

        $data = $this->getReportData($reportType, $request, $fromDate, $toDate);

        return view('reports.index', compact('reportType', 'data', 'fromDate', 'toDate'));
    }

    /**
     * Downloadable PDF report.
     */
    public function exportPdf(Request $request): Response
    {
        $reportType = $this->validatedReportType($request);
        $fromDate = $request->get('from_date', date('Y-m-d', strtotime('-30 days')));
        $toDate = $request->get('to_date', date('Y-m-d'));

        $data = $this->getReportData($reportType, $request, $fromDate, $toDate);
        $title = str_replace('_', ' ', ucwords($reportType, '_'));

        $pdf = Pdf::loadView('reports.pdf', compact('reportType', 'data', 'fromDate', 'toDate', 'title'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("report_{$reportType}_" . date('Ymd_His') . '.pdf');
    }

    public function export(Request $request): StreamedResponse
    {
        $reportType = $this->validatedReportType($request);
        $fromDate = $request->get('from_date', date('Y-m-d', strtotime('-30 days')));
        $toDate = $request->get('to_date', date('Y-m-d'));

        $data = $this->getReportData($reportType, $request, $fromDate, $toDate);
        $filename = "report_{$reportType}_" . date('Ymd_His') . ".csv";

        return response()->stream(function () use ($reportType, $data) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            switch ($reportType) {
                case 'motor_stock':
                    fputcsv($handle, ['Motor ID', 'Barcode', 'Customer', 'Make', 'Model', 'HP', 'kW', 'Stage', 'Bay', 'Days in Shop', 'Inward Date']);
                    foreach ($data['motors'] as $m) {
                        fputcsv($handle, [
                            $m->motor_id,
                            $m->barcode,
                            $m->customer?->name,
                            $m->make,
                            $m->model,
                            $m->rating_hp,
                            $m->rating_kw,
                            $m->status,
                            $m->location?->name ?? 'Unassigned',
                            (int) now()->diffInDays($m->received_date),
                            $m->received_date?->format('Y-m-d H:i'),
                        ]);
                    }
                    break;

                case 'copper_stock':
                    fputcsv($handle, ['SWG Gauge', 'Diameter (mm)', 'Description', 'Total Inward (kg)', 'Total Issued (kg)', 'Total Returned (kg)', 'Current Stock (kg)', 'Reorder Level', 'Status']);
                    foreach ($data['copper'] as $cop) {
                        fputcsv($handle, [
                            $cop['swg_gauge'],
                            $cop['diameter'],
                            $cop['name'],
                            $cop['inward_total'],
                            $cop['issued_total'],
                            $cop['returned_total'],
                            $cop['current_stock'],
                            $cop['reorder_level'],
                            $cop['status'],
                        ]);
                    }
                    break;

                case 'daily_inward':
                    fputcsv($handle, ['Inward Date', 'Type', 'ID / Lot', 'Customer / Supplier', 'Item Details', 'Qty / Specs', 'Received By']);
                    foreach ($data['motors'] as $m) {
                        fputcsv($handle, [$m->received_date?->format('Y-m-d H:i'), 'Motor', $m->motor_id, $m->customer?->name, "{$m->make} {$m->model}", "{$m->rating_hp} HP / {$m->job_type}", $m->receiver?->name]);
                    }
                    foreach ($data['materials'] as $l) {
                        fputcsv($handle, [$l->inward_date?->format('Y-m-d H:i'), 'Material Lot', $l->lot_number, $l->supplier?->name ?? 'Direct', $l->material?->name, "{$l->opening_weight} {$l->material?->unit}", $l->receiver?->name]);
                    }
                    break;

                case 'daily_dispatch':
                    fputcsv($handle, ['Dispatch Date', 'Dispatch ID', 'Motor ID', 'Customer', 'Make / Specs', 'Challan No', 'Transporter', 'Vehicle No', 'Dispatcher']);
                    foreach ($data['dispatches'] as $d) {
                        fputcsv($handle, [
                            $d->dispatched_at?->format('Y-m-d H:i'),
                            $d->dispatch_id,
                            $d->motor?->motor_id,
                            $d->customer?->name,
                            "{$d->motor?->make} ({$d->motor?->rating_hp} HP)",
                            $d->challan_number,
                            $d->transporter,
                            $d->vehicle_number,
                            $d->dispatcher?->name,
                        ]);
                    }
                    break;

                case 'motor_pending':
                    fputcsv($handle, ['Motor ID', 'Job ID', 'Customer', 'Make / Model', 'HP/kW', 'Stage', 'Bay', 'Days in Shop', 'Urgency', 'Inward Date']);
                    foreach ($data['motors'] as $m) {
                        $days = (int) now()->diffInDays($m->received_date);
                        $urgency = $days > 14 ? 'OVERDUE' : ($days > 7 ? 'CAUTION' : 'NORMAL');
                        fputcsv($handle, [$m->motor_id, $m->jobCard?->job_id, $m->customer?->name, "{$m->make} {$m->model}", "{$m->rating_hp} HP", $m->status, $m->location?->name, $days, $urgency, $m->received_date?->format('Y-m-d')]);
                    }
                    break;

                case 'material_stock':
                    fputcsv($handle, ['Material Name', 'Category', 'SWG/Spec', 'Current Stock', 'Unit', 'Reorder Level', 'Deficit', 'Stock Health']);
                    foreach ($data['materials'] as $mat) {
                        fputcsv($handle, [
                            $mat->name,
                            $mat->category,
                            $mat->swg_gauge ?? $mat->specification,
                            $mat->current_stock,
                            $mat->unit,
                            $mat->reorder_level,
                            $mat->deficit,
                            $mat->health,
                        ]);
                    }
                    break;

                case 'motor_consumption':
                case 'material_consumption':
                    fputcsv($handle, ['Motor ID', 'Job ID', 'Customer', 'Material Name', 'SWG', 'Lot Number', 'Issued Qty', 'Returned Qty', 'Net Consumed', 'Unit']);
                    foreach ($data['rows'] as $r) {
                        fputcsv($handle, [
                            $r['motor_id'],
                            $r['job_id'],
                            $r['customer'],
                            $r['material'],
                            $r['swg'],
                            $r['lot'],
                            $r['issued'],
                            $r['returned'],
                            $r['consumed'],
                            $r['unit'],
                        ]);
                    }
                    break;

                case 'technician_work':
                    fputcsv($handle, ['Technician', 'Process Stage', 'Motor ID', 'Job ID', 'Customer', 'Status', 'Started At', 'Completed At', 'Remarks']);
                    foreach ($data['activities'] as $act) {
                        fputcsv($handle, [
                            $act->technician?->name ?? 'Unassigned',
                            $act->process?->name,
                            $act->jobCard?->motor?->motor_id,
                            $act->jobCard?->job_id,
                            $act->jobCard?->motor?->customer?->name,
                            $act->status,
                            $act->started_at?->format('Y-m-d H:i'),
                            $act->completed_at?->format('Y-m-d H:i'),
                            $act->remarks,
                        ]);
                    }
                    break;

                case 'rework_report':
                    fputcsv($handle, ['Motor ID', 'Customer', 'Make / Specs', 'Current Status', 'Tested Date', 'Tester', 'Result', 'Failed Parameters', 'Remarks']);
                    foreach ($data['test_failures'] as $tf) {
                        fputcsv($handle, [
                            $tf->motor?->motor_id,
                            $tf->motor?->customer?->name,
                            "{$tf->motor?->make} ({$tf->motor?->rating_hp} HP)",
                            $tf->motor?->status,
                            $tf->tested_at?->format('Y-m-d H:i'),
                            $tf->tester?->name,
                            $tf->result,
                            "IR: {$tf->insulation_resistance}, WR: {$tf->winding_resistance}, Vib: {$tf->vibration}",
                            $tf->remarks,
                        ]);
                    }
                    break;

                case 'low_stock':
                    fputcsv($handle, ['Material Name', 'Category', 'SWG/Spec', 'Current Stock', 'Unit', 'Reorder Level', 'Deficit Quantity']);
                    foreach ($data['low_materials'] as $lm) {
                        fputcsv($handle, [
                            $lm->name,
                            $lm->category,
                            $lm->swg_gauge ?? $lm->specification,
                            $lm->current_stock,
                            $lm->unit,
                            $lm->reorder_level,
                            $lm->deficit,
                        ]);
                    }
                    break;

                case 'stock_adjustment':
                    fputcsv($handle, ['Date', 'Txn ID', 'Type', 'Material', 'Lot Number', 'Quantity', 'Reason Code', 'Approved By', 'Remarks']);
                    foreach ($data['adjustments'] as $adj) {
                        fputcsv($handle, [
                            $adj->transaction_date?->format('Y-m-d H:i'),
                            $adj->transaction_id,
                            $adj->type,
                            $adj->material?->name,
                            $adj->lot?->lot_number,
                            $adj->quantity,
                            $adj->reason?->description,
                            $adj->approver?->name,
                            $adj->remarks,
                        ]);
                    }
                    break;

                case 'completed_not_dispatched':
                    fputcsv($handle, ['Motor ID', 'Job ID', 'Customer', 'Customer Phone', 'Make / Model', 'HP/kW', 'Status', 'Bay Location', 'Days Waiting']);
                    foreach ($data['motors'] as $m) {
                        fputcsv($handle, [
                            $m->motor_id,
                            $m->jobCard?->job_id,
                            $m->customer?->name,
                            $m->customer?->phone,
                            "{$m->make} {$m->model}",
                            "{$m->rating_hp} HP",
                            $m->status,
                            $m->location?->name ?? 'Finished Store',
                            (int) now()->diffInDays($m->updated_at),
                        ]);
                    }
                    break;
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function getReportData(string $reportType, Request $request, string $fromDate, string $toDate): array
    {
        if ($reportType === 'material_consumption') {
            $reportType = 'motor_consumption';
        }

        $data = [];
        $start = $fromDate . ' 00:00:00';
        $end = $toDate . ' 23:59:59';

        switch ($reportType) {
            case 'motor_stock':
                $query = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])
                    ->with(['customer', 'location', 'jobCard']);
                if ($request->filled('status')) {
                    $query->where('status', $request->status);
                }
                if ($request->filled('customer_id')) {
                    $query->where('customer_id', $request->customer_id);
                }
                $data['motors'] = $query->orderByDesc('id')->get();
                $data['customers'] = Customer::where('is_active', true)->orderBy('name')->get();
                break;

            case 'copper_stock':
                $copperMaterials = Material::copper()
                    ->where('is_active', true)
                    ->with(['lots'])
                    ->orderBy('swg_gauge')
                    ->get();

                $copperRows = [];
                foreach ($copperMaterials as $cop) {
                    $inward = (float) StockTransaction::where('material_id', $cop->id)->where('type', 'inward')->sum('quantity');
                    $issued = (float) StockTransaction::where('material_id', $cop->id)->where('type', 'issue')->sum(DB::raw('ABS(quantity)'));
                    $returned = (float) StockTransaction::where('material_id', $cop->id)->where('type', 'return')->sum('quantity');
                    $current = (float) $cop->lots()->sum('current_weight');

                    $copperRows[] = [
                        'id' => $cop->id,
                        'name' => $cop->name,
                        'swg_gauge' => $cop->swg_gauge ?? '—',
                        'diameter' => $cop->diameter ?? '—',
                        'inward_total' => $inward,
                        'issued_total' => $issued,
                        'returned_total' => $returned,
                        'current_stock' => $current,
                        'reorder_level' => (float) $cop->reorder_level,
                        'status' => $current <= $cop->reorder_level ? 'LOW STOCK' : 'HEALTHY',
                    ];
                }
                $data['copper'] = $copperRows;
                break;

            case 'daily_inward':
                $data['motors'] = Motor::whereBetween('received_date', [$start, $end])
                    ->with(['customer', 'receiver'])
                    ->orderByDesc('id')
                    ->get();
                $data['materials'] = MaterialLot::whereBetween('inward_date', [$start, $end])
                    ->with(['material', 'supplier', 'receiver'])
                    ->orderByDesc('id')
                    ->get();
                break;

            case 'daily_dispatch':
                $data['dispatches'] = Dispatch::whereBetween('dispatched_at', [$start, $end])
                    ->with(['motor', 'customer', 'dispatcher'])
                    ->orderByDesc('id')
                    ->get();
                break;

            case 'motor_pending':
                $query = Motor::whereNotIn('status', ['FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED', 'CANCELLED'])
                    ->with(['customer', 'location', 'jobCard']);
                if ($request->filled('stage')) {
                    $query->where('status', $request->stage);
                }
                $data['motors'] = $query->orderBy('received_date')->get();
                break;

            case 'material_stock':
                $materials = Material::where('is_active', true)->with(['lots', 'category', 'subcategory'])->orderBy(
                    MaterialCategory::select('name')->whereColumn('material_categories.id', 'materials.category_id')
                )->orderBy('name')->get();
                $matRows = [];
                foreach ($materials as $m) {
                    $stock = (float) $m->lots()->sum('current_weight');
                    $reorder = (float) $m->reorder_level;
                    $matRows[] = (object) [
                        'id' => $m->id,
                        'name' => $m->name,
                        'category' => $m->categoryLabel(),
                        'swg_gauge' => $m->swg_gauge,
                        'specification' => $m->specification,
                        'unit' => $m->unit,
                        'current_stock' => $stock,
                        'reorder_level' => $reorder,
                        'deficit' => max(0, $reorder - $stock),
                        'health' => $stock <= $reorder ? 'LOW' : 'OK',
                    ];
                }
                $data['materials'] = $matRows;
                break;

            case 'motor_consumption':
                $txns = StockTransaction::whereIn('type', ['issue', 'return'])
                    ->whereNotNull('motor_id')
                    ->where('is_cancelled', false)
                    ->with(['motor.customer', 'motor.jobCard', 'material', 'lot'])
                    ->orderByDesc('id')
                    ->get();

                $groups = [];
                foreach ($txns as $t) {
                    $key = $t->motor_id . '_' . $t->material_lot_id;
                    if (!isset($groups[$key])) {
                        $groups[$key] = [
                            'motor_id' => $t->motor?->motor_id ?? 'N/A',
                            'job_id' => $t->motor?->jobCard?->job_id ?? 'N/A',
                            'customer' => $t->motor?->customer?->name ?? 'N/A',
                            'material' => $t->material?->name ?? 'N/A',
                            'swg' => $t->material?->swg_gauge ?? '—',
                            'lot' => $t->lot?->lot_number ?? 'N/A',
                            'unit' => $t->material?->unit ?? 'kg',
                            'issued' => 0.0,
                            'returned' => 0.0,
                            'consumed' => 0.0,
                        ];
                    }
                    if ($t->type === 'issue') {
                        $groups[$key]['issued'] += abs((float) $t->quantity);
                    } else {
                        $groups[$key]['returned'] += (float) $t->quantity;
                    }
                }
                foreach ($groups as &$g) {
                    $g['consumed'] = max(0, round($g['issued'] - $g['returned'], 4));
                }
                $data['rows'] = array_values($groups);
                break;

            case 'technician_work':
                $data['activities'] = ProcessActivity::with([
                    'technician',
                    'jobCard.motor.customer',
                    'process',
                ])->orderByDesc('updated_at')->paginate(50);
                break;

            case 'rework_report':
                $data['rework_motors'] = Motor::where('status', 'REWORK')
                    ->with(['customer', 'location', 'jobCard'])
                    ->orderByDesc('id')
                    ->get();

                $data['test_failures'] = TestRecord::whereIn('result', ['fail', 'rework'])
                    ->with(['motor.customer', 'tester'])
                    ->orderByDesc('id')
                    ->get();
                break;

            case 'low_stock':
                $allMats = Material::where('is_active', true)->with(['lots', 'category', 'subcategory'])->get();
                $low = [];
                foreach ($allMats as $m) {
                    $stock = (float) $m->lots()->sum('current_weight');
                    $reorder = (float) $m->reorder_level;
                    if ($stock <= $reorder) {
                        $low[] = (object) [
                            'name' => $m->name,
                            'category' => $m->categoryLabel(),
                            'swg_gauge' => $m->swg_gauge,
                            'specification' => $m->specification,
                            'unit' => $m->unit,
                            'current_stock' => $stock,
                            'reorder_level' => $reorder,
                            'deficit' => round($reorder - $stock, 3),
                        ];
                    }
                }
                $data['low_materials'] = $low;
                break;

            case 'stock_adjustment':
                $data['adjustments'] = StockTransaction::whereIn('type', ['adjustment', 'scrap'])
                    ->with(['material', 'lot', 'reason', 'approver', 'performer'])
                    ->orderByDesc('id')
                    ->paginate(50);
                break;

            case 'completed_not_dispatched':
                $data['motors'] = Motor::whereIn('status', ['FINISHED', 'READY_FOR_DISPATCH'])
                    ->with(['customer', 'location', 'testRecords', 'jobCard'])
                    ->orderBy('updated_at')
                    ->get();
                break;
        }

        return $data;
    }

    private function validatedReportType(Request $request): string
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(self::REPORT_TYPES)],
        ]);

        return $data['type'] ?? 'motor_stock';
    }
}

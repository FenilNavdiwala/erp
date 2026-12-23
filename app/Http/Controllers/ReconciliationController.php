<?php

namespace App\Http\Controllers;

use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Reason;
use App\Models\StockReconciliation;
use App\Models\StockReconciliationItem;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function index(): View
    {
        $reconciliations = StockReconciliation::with(['performer', 'approver', 'items'])
            ->orderByDesc('id')
            ->paginate(25);

        $activeLots = MaterialLot::where('is_active', true)->with('material')->orderBy('lot_number')->get();
        $motorsInWorkshop = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])
            ->with(['customer', 'location'])
            ->orderBy('motor_id')
            ->get();

        return view('reconciliation.index', compact('reconciliations', 'activeLots', 'motorsInWorkshop'));
    }

    public function show(StockReconciliation $reconciliation): View
    {
        $reconciliation->load([
            'performer',
            'approver',
            'items.materialLot.material',
            'items.motor.customer',
            'items.motor.location',
        ]);

        return view('reconciliation.show', compact('reconciliation'));
    }

    /**
     * Create a draft reconciliation with material counts + motor presence.
     * Adjustments are applied only after supervisor approval.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'reconciliation_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.material_lot_id' => ['required_with:items', 'exists:material_lots,id'],
            'items.*.physical_quantity' => ['required_with:items', 'numeric', 'min:0'],
            'motors' => ['nullable', 'array'],
            'motors.*.motor_id' => ['required_with:motors', 'exists:motors,id'],
            'motors.*.is_present' => ['nullable', 'boolean'],
        ]);

        $materialItems = $data['items'] ?? [];
        $motorItems = $data['motors'] ?? [];

        if (count($materialItems) === 0 && count($motorItems) === 0) {
            $err = 'Add at least one material count or motor presence check.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $err], 422);
            }
            return back()->with('error', $err)->withInput();
        }

        return DB::transaction(function () use ($data, $request, $materialItems, $motorItems) {
            $rec = StockReconciliation::create([
                'reconciliation_date' => $data['reconciliation_date'],
                'status' => 'draft',
                'remarks' => $data['remarks'] ?? null,
                'performed_by' => Auth::id(),
                'approved_by' => null,
                'approved_at' => null,
            ]);

            foreach ($materialItems as $item) {
                $lot = MaterialLot::findOrFail($item['material_lot_id']);
                $sysQty = (float) $lot->current_weight;
                $physQty = (float) $item['physical_quantity'];
                $diff = round($physQty - $sysQty, 4);

                StockReconciliationItem::create([
                    'reconciliation_id' => $rec->id,
                    'material_lot_id' => $lot->id,
                    'motor_id' => null,
                    'system_quantity' => $sysQty,
                    'physical_quantity' => $physQty,
                    'difference' => $diff,
                    'item_type' => 'material',
                    'is_matched' => abs($diff) < 0.001,
                ]);
            }

            foreach ($motorItems as $item) {
                $motor = Motor::findOrFail($item['motor_id']);
                $isPresent = filter_var($item['is_present'] ?? false, FILTER_VALIDATE_BOOLEAN);

                StockReconciliationItem::create([
                    'reconciliation_id' => $rec->id,
                    'material_lot_id' => null,
                    'motor_id' => $motor->id,
                    'system_quantity' => 1,
                    'physical_quantity' => $isPresent ? 1 : 0,
                    'difference' => $isPresent ? 0 : -1,
                    'item_type' => 'motor',
                    'is_matched' => $isPresent,
                ]);
            }

            AuditService::log(
                action: 'stock_reconciliation_draft',
                module: 'reconciliation',
                recordType: StockReconciliation::class,
                recordId: $rec->id,
                newValues: $rec->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Stock audit saved as draft. Awaiting supervisor approval.',
                    'reconciliation' => $rec->load('items'),
                ], 201);
            }

            return redirect()->route('stock-reconciliation.show', $rec->id)
                ->with('success', 'Stock audit saved as DRAFT. Submit to a supervisor for approval before stock is adjusted.');
        });
    }

    /**
     * Supervisor/admin approval — applies material stock adjustments and locks the audit.
     */
    public function approve(Request $request, StockReconciliation $reconciliation): JsonResponse|RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasPermission('stock_reconciliation.approve'))) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Only a Supervisor or Administrator can approve stock reconciliation.'], 403);
            }
            abort(403, 'Only a Supervisor or Administrator can approve stock reconciliation.');
        }

        if ($reconciliation->status === 'approved') {
            $err = 'This reconciliation is already approved.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $err], 409);
            }
            return back()->with('error', $err);
        }

        return DB::transaction(function () use ($request, $reconciliation) {
            $reconciliation->load('items.materialLot');
            $adjustmentReason = Reason::where('type', 'adjustment')->where('is_active', true)->first();

            foreach ($reconciliation->items->where('item_type', 'material') as $item) {
                $diff = (float) $item->difference;
                if (abs($diff) < 0.001 || !$item->material_lot_id) {
                    continue;
                }

                $lot = MaterialLot::lockForUpdate()->find($item->material_lot_id);
                if (!$lot) {
                    continue;
                }

                $physQty = (float) $item->physical_quantity;
                $sysQty = (float) $lot->current_weight;
                $actualDiff = round($physQty - $sysQty, 4);

                $lot->current_weight = $physQty;
                $lot->save();

                StockTransaction::create([
                    'transaction_id' => StockTransaction::nextTransactionId(),
                    'type' => 'adjustment',
                    'material_lot_id' => $lot->id,
                    'material_id' => $lot->material_id,
                    'quantity' => $actualDiff,
                    'balance_after' => $physQty,
                    'reason_id' => $adjustmentReason?->id,
                    'remarks' => "Approved Stock Reconciliation #{$reconciliation->id}: System {$sysQty} → Physical {$physQty}",
                    'approved_by' => Auth::id(),
                    'performed_by' => Auth::id(),
                    'transaction_date' => now(),
                ]);
            }

            $reconciliation->status = 'approved';
            $reconciliation->approved_by = Auth::id();
            $reconciliation->approved_at = now();
            $reconciliation->save();

            AuditService::log(
                action: 'stock_reconciliation_approve',
                module: 'reconciliation',
                recordType: StockReconciliation::class,
                recordId: $reconciliation->id,
                newValues: [
                    'status' => 'approved',
                    'approved_by' => Auth::id(),
                ]
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Reconciliation approved. Stock adjustments applied.',
                    'reconciliation' => $reconciliation->fresh('items'),
                ]);
            }

            return redirect()->route('stock-reconciliation.show', $reconciliation->id)
                ->with('success', 'Reconciliation approved. Material stock adjustments have been applied and audited.');
        });
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}

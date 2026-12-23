<?php

namespace App\Http\Controllers;

use App\Models\JobCard;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Reason;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryOperationController extends Controller
{
    // Material Inward View
    public function inward(): View
    {
        $materials = Material::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $recentLots = MaterialLot::with(['material', 'supplier', 'location'])->orderByDesc('id')->take(25)->get();

        return view('inventory.inward', compact('materials', 'suppliers', 'locations', 'recentLots'));
    }

    // Material Inward Store API / Form
    public function storeInward(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'purchase_reference' => ['nullable', 'string', 'max:100'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $lotNumber = CodeGenerator::next('material_lots', 'lot_number', 'LOT');
            $barcode = "BC-{$lotNumber}";

            $lot = MaterialLot::create([
                'material_id' => $data['material_id'],
                'lot_number' => $lotNumber,
                'barcode' => $barcode,
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_reference' => $data['purchase_reference'] ?? null,
                'unit_rate' => $data['unit_rate'] ?? null,
                'opening_weight' => $data['quantity'],
                'current_weight' => $data['quantity'],
                'location_id' => $data['location_id'] ?? null,
                'inward_date' => now(),
                'received_by' => Auth::id(),
                'is_active' => true,
            ]);

            StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'inward',
                'material_lot_id' => $lot->id,
                'material_id' => $lot->material_id,
                'quantity' => $data['quantity'],
                'balance_after' => $data['quantity'],
                'reference_document' => $data['purchase_reference'] ?? null,
                'remarks' => $data['remarks'] ?? 'Stock inward receipt',
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            if (!empty($data['unit_rate']) && (float) $data['unit_rate'] > 0) {
                $material = Material::find($lot->material_id);
                if ($material && (float) $material->unit_rate <= 0) {
                    $material->unit_rate = $data['unit_rate'];
                    $material->save();
                }
            }

            AuditService::log(
                action: 'material_inward',
                module: 'inventory',
                recordType: MaterialLot::class,
                recordId: $lot->id,
                newValues: $lot->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Material inward recorded successfully. Lot {$lotNumber} generated.",
                    'lot' => $lot->load('material', 'supplier'),
                ], 201);
            }

            return redirect()->route('inventory.inward')
                ->with('success', "Material lot {$lotNumber} recorded successfully ({$data['quantity']} units).");
        }, 3);
    }

    // Material Issue View
    public function issue(): View
    {
        $activeMotors = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])->with('customer')->orderByDesc('id')->get();
        $lots = MaterialLot::where('is_active', true)->where('current_weight', '>', 0)->with('material')->orderBy('lot_number')->get();
        $recentIssues = StockTransaction::where('type', 'issue')->with(['material', 'lot', 'motor', 'performer'])->orderByDesc('id')->take(25)->get();

        return view('inventory.issue', compact('activeMotors', 'lots', 'recentIssues'));
    }

    // Material Issue Store
    public function storeIssue(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'motor_id' => ['required', 'exists:motors,id'],
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'remarks' => ['nullable', 'string'],
            'is_override' => ['boolean'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $lot = MaterialLot::lockForUpdate()->findOrFail($data['material_lot_id']);
            $motor = Motor::findOrFail($data['motor_id']);
            $jobCard = JobCard::where('motor_id', $motor->id)->first();

            if (in_array($motor->status, ['DISPATCHED', 'CANCELLED'], true)) {
                $err = "Cannot issue material: Motor {$motor->motor_id} is {$motor->status}.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            $qty = (float) $data['quantity'];
            $isOverride = $request->boolean('is_override', false);

            if ($lot->current_weight < $qty) {
                if (!$isOverride) {
                    if ($request->wantsJson()) {
                        return response()->json([
                            'message' => "Insufficient stock. Available: {$lot->current_weight}, requested: {$qty}.",
                        ], 422);
                    }
                    return back()->with('error', "Insufficient stock in lot {$lot->lot_number}. Available: {$lot->current_weight}.")->withInput();
                }

                // Check supervisor / admin permission for stock override
                $user = $this->currentUser();
                if (!$user || (!$user->isSuperAdmin() && !$user->hasPermission('materials.override_limit'))) {
                    if ($request->wantsJson()) {
                        return response()->json([
                            'message' => 'Stock override authorization denied. Only a Supervisor or Administrator can override stock limits.',
                        ], 403);
                    }
                    return back()->with('error', 'Stock override authorization denied. Only a Supervisor or Administrator can override stock limits.')->withInput();
                }
            }

            $balanceAfter = max(0, $lot->current_weight - $qty);
            $lot->current_weight = $balanceAfter;
            $lot->save();

            $txn = StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'issue',
                'material_lot_id' => $lot->id,
                'material_id' => $lot->material_id,
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard?->id,
                'quantity' => -$qty,
                'balance_after' => $balanceAfter,
                'remarks' => $data['remarks'] ?? null,
                'is_override' => $isOverride,
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            AuditService::log(
                action: 'material_issue',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $txn->id,
                newValues: $txn->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Material issued to Motor {$motor->motor_id} successfully.",
                    'transaction' => $txn,
                ], 201);
            }

            return redirect()->route('inventory.issue')
                ->with('success', "Issued {$qty} from lot {$lot->lot_number} to Motor {$motor->motor_id}.");
        });
    }

    // Material Issue Update (Edit)
    public function updateIssue(Request $request, StockTransaction $transaction): JsonResponse|RedirectResponse
    {
        if ($transaction->type !== 'issue' || $transaction->is_cancelled) {
            $err = 'Only active material issue transactions can be edited.';
            return $request->wantsJson()
                ? response()->json(['message' => $err], 422)
                : back()->with('error', $err);
        }

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($request, $transaction, $data) {
            $lot = MaterialLot::lockForUpdate()->findOrFail($transaction->material_lot_id);
            $oldQty = abs((float) $transaction->quantity);
            $newQty = (float) $data['quantity'];
            $diff = $newQty - $oldQty;

            if ($diff > 0 && $lot->current_weight < $diff) {
                $err = "Insufficient stock in lot {$lot->lot_number}. Available: {$lot->current_weight}, additional needed: {$diff}.";
                return $request->wantsJson()
                    ? response()->json(['message' => $err], 422)
                    : back()->with('error', $err);
            }

            $oldValues = $transaction->toArray();
            $lot->current_weight = max(0, $lot->current_weight - $diff);
            $lot->save();

            $transaction->quantity = number_format(-$newQty, 3, '.', '');
            $transaction->balance_after = number_format((float) $lot->current_weight, 3, '.', '');
            $transaction->remarks = $data['remarks'] ?? null;
            $transaction->save();

            AuditService::log(
                action: 'material_issue_update',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $transaction->id,
                oldValues: $oldValues,
                newValues: $transaction->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Issue {$transaction->transaction_id} updated successfully.",
                    'transaction' => $transaction->fresh(['material', 'lot', 'motor']),
                ]);
            }

            return redirect()->route('inventory.issue')
                ->with('success', "Updated issue {$transaction->transaction_id} to {$newQty}.");
        });
    }

    // Material Issue Delete (deducts issued qty & restores lot stock)
    public function destroyIssue(Request $request, StockTransaction $transaction): JsonResponse|RedirectResponse
    {
        if ($transaction->type !== 'issue') {
            $err = 'Only material issue transactions can be deleted here.';
            return $request->wantsJson()
                ? response()->json(['message' => $err], 422)
                : back()->with('error', $err);
        }

        if ($transaction->is_cancelled) {
            $err = "Transaction {$transaction->transaction_id} is already cancelled.";
            return $request->wantsJson()
                ? response()->json(['message' => $err], 422)
                : back()->with('error', $err);
        }

        $relatedReturns = StockTransaction::where('motor_id', $transaction->motor_id)
            ->where('material_lot_id', $transaction->material_lot_id)
            ->where('type', 'return')
            ->where('is_cancelled', false)
            ->exists();

        if ($relatedReturns) {
            $err = "Cannot delete issue {$transaction->transaction_id}: returns already exist for this motor & lot. Cancel those returns first.";
            return $request->wantsJson()
                ? response()->json(['message' => $err], 422)
                : back()->with('error', $err);
        }

        return DB::transaction(function () use ($request, $transaction) {
            $lot = MaterialLot::lockForUpdate()->find($transaction->material_lot_id);
            $issuedQty = abs((float) $transaction->quantity);

            if ($lot) {
                $lot->current_weight += $issuedQty;
                $lot->save();
            }

            $txnId = $transaction->transaction_id;
            $recordId = $transaction->id;
            $oldValues = $transaction->toArray();

            $transaction->delete();

            AuditService::log(
                action: 'material_issue_delete',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $recordId,
                oldValues: $oldValues,
                newValues: [
                    'deleted' => true,
                    'restored_weight' => $issuedQty,
                    'lot_balance_after_delete' => $lot?->current_weight,
                ]
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Issue {$txnId} deleted and {$issuedQty} restored to stock.",
                ]);
            }

            return redirect()->route('inventory.issue')
                ->with('success', "Deleted issue {$txnId} and restored {$issuedQty} to lot stock.");
        });
    }

    // Material Return View
    public function returnView(): View
    {
        $activeMotors = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])->with('customer')->orderByDesc('id')->get();
        $recentReturns = StockTransaction::where('type', 'return')->with(['material', 'lot', 'motor', 'performer'])->orderByDesc('id')->take(25)->get();

        return view('inventory.return', compact('activeMotors', 'recentReturns'));
    }

    // Material Return Store
    public function storeReturn(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'motor_id' => ['required', 'exists:motors,id'],
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $lot = MaterialLot::lockForUpdate()->findOrFail($data['material_lot_id']);
            $motor = Motor::findOrFail($data['motor_id']);
            $jobCard = JobCard::where('motor_id', $motor->id)->first();
            $qty = (float) $data['quantity'];

            if (in_array($motor->status, ['DISPATCHED', 'CANCELLED'], true)) {
                $err = "Cannot return material: Motor {$motor->motor_id} is {$motor->status}.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            // Validate that returned quantity cannot exceed issued minus already returned
            $totalIssued = (float) StockTransaction::where('motor_id', $motor->id)
                ->where('material_lot_id', $lot->id)
                ->where('type', 'issue')
                ->where('is_cancelled', false)
                ->sum(DB::raw('ABS(quantity)'));

            $totalReturned = (float) StockTransaction::where('motor_id', $motor->id)
                ->where('material_lot_id', $lot->id)
                ->where('type', 'return')
                ->where('is_cancelled', false)
                ->sum('quantity');

            $maxReturnable = round(max(0, $totalIssued - $totalReturned), 4);

            if ($qty > $maxReturnable) {
                $err = "Return rejected: Quantity ({$qty}) exceeds max returnable ({$maxReturnable}) for this motor & lot (Issued: {$totalIssued}, Already Returned: {$totalReturned}).";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err)->withInput();
            }

            $lot->current_weight += $qty;
            $lot->save();

            $txn = StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'return',
                'material_lot_id' => $lot->id,
                'material_id' => $lot->material_id,
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard?->id,
                'quantity' => $qty,
                'balance_after' => $lot->current_weight,
                'remarks' => $data['remarks'] ?? 'Returned unused material',
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            AuditService::log(
                action: 'material_return',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $txn->id,
                newValues: $txn->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Returned {$qty} to lot {$lot->lot_number} successfully.",
                    'transaction' => $txn,
                ], 201);
            }

            return redirect()->route('inventory.return')
                ->with('success', "Successfully returned {$qty} units to lot {$lot->lot_number}.");
        });
    }

    // Stock Adjustments View
    public function adjustments(): View
    {
        $adjustments = StockTransaction::whereIn('type', ['adjustment', 'scrap'])
            ->with(['material', 'lot', 'reason', 'approver', 'performer'])
            ->orderByDesc('id')
            ->paginate(25);

        $lots = MaterialLot::where('is_active', true)->with('material')->get();
        $reasons = Reason::whereIn('type', ['adjustment', 'scrap'])->where('is_active', true)->get();

        return view('inventory.adjustments', compact('adjustments', 'lots', 'reasons'));
    }

    // Stock Adjustment Store
    public function storeAdjustment(Request $request): JsonResponse|RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasPermission('materials.adjust'))) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Unauthorized: Stock adjustment requires supervisor or admin authorization.'], 403);
            }
            return back()->with('error', 'Unauthorized: Stock adjustment requires supervisor or admin authorization.');
        }

        $data = $request->validate([
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'type' => ['required', 'in:adjustment,scrap'],
            'quantity' => ['required', 'numeric'],
            'reason_id' => ['required', 'exists:reasons,id'],
            'remarks' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $lot = MaterialLot::lockForUpdate()->findOrFail($data['material_lot_id']);
            $qty = (float) $data['quantity'];

            $newBalance = $lot->current_weight + $qty;
            if ($newBalance < 0) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Resulting balance cannot be negative.'], 422);
                }
                return back()->with('error', 'Adjustment would cause negative inventory balance.');
            }

            $lot->current_weight = $newBalance;
            $lot->save();

            $txn = StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => $data['type'],
                'material_lot_id' => $lot->id,
                'material_id' => $lot->material_id,
                'quantity' => $qty,
                'balance_after' => $newBalance,
                'reason_id' => $data['reason_id'],
                'remarks' => $data['remarks'],
                'approved_by' => Auth::id(),
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            AuditService::log(
                action: 'stock_adjustment',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $txn->id,
                newValues: $txn->toArray()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Stock adjustment recorded successfully.',
                    'transaction' => $txn,
                ], 201);
            }

            return redirect()->route('inventory.adjustments')
                ->with('success', "Stock adjustment for lot {$lot->lot_number} recorded.");
        });
    }

    public function findByBarcode(string $barcode): JsonResponse
    {
        $lot = MaterialLot::with(['material', 'supplier', 'location'])
            ->where(function ($q) use ($barcode) {
                $q->where('barcode', $barcode)->orWhere('lot_number', $barcode);
            })
            ->first();

        if (!$lot) {
            return response()->json(['message' => 'Material lot not found with barcode/Lot No.'], 404);
        }

        return response()->json($lot);
    }

    public function getLotDetails(MaterialLot $lot): JsonResponse
    {
        return response()->json($lot->load('material', 'supplier', 'location'));
    }

    public function getMotorIssuedMaterials(Motor $motor): JsonResponse
    {
        $transactions = StockTransaction::where('motor_id', $motor->id)
            ->whereIn('type', ['issue', 'return'])
            ->with(['material', 'lot'])
            ->get();

        return response()->json($transactions);
    }

    public function getIssuedLotsForMotor(Motor $motor): JsonResponse
    {
        $issuedLots = StockTransaction::where('motor_id', $motor->id)
            ->whereIn('type', ['issue', 'return'])
            ->where('is_cancelled', false)
            ->with(['material', 'lot'])
            ->get()
            ->groupBy('material_lot_id')
            ->map(function ($txns) {
                $issued = (float) $txns->where('type', 'issue')->sum(fn($t) => abs((float) $t->quantity));
                $returned = (float) $txns->where('type', 'return')->sum(fn($t) => (float) $t->quantity);
                $remaining = max(0, round($issued - $returned, 4));
                $first = $txns->first();
                return [
                    'material_lot_id' => $first->material_lot_id,
                    'lot_number' => $first->lot?->lot_number,
                    'material_name' => $first->material?->name,
                    'swg' => $first->material?->swg_gauge,
                    'unit' => $first->material?->unit,
                    'issued_quantity' => $issued,
                    'returned_quantity' => $returned,
                    'remaining_returnable' => $remaining,
                ];
            })
            ->filter(fn($item) => $item['remaining_returnable'] > 0)
            ->values();

        return response()->json($issuedLots);
    }

    /**
     * Soft-cancel a stock transaction while preserving history.
     * Reverses the lot balance effect; original row remains with is_cancelled=true.
     */
    public function cancelTransaction(Request $request, StockTransaction $transaction): JsonResponse|RedirectResponse
    {
        $user = $this->currentUser();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasPermission('materials.adjust'))) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Only Supervisor/Admin can cancel stock transactions.'], 403);
            }
            abort(403, 'Only Supervisor/Admin can cancel stock transactions.');
        }

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        if ($transaction->is_cancelled) {
            $err = 'This transaction is already cancelled.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $err], 409);
            }
            return back()->with('error', $err);
        }

        // Block cancelling an issue if returns already exist for same motor+lot (stock integrity)
        if ($transaction->type === 'issue' && $transaction->motor_id) {
            $relatedReturns = StockTransaction::where('motor_id', $transaction->motor_id)
                ->where('material_lot_id', $transaction->material_lot_id)
                ->where('type', 'return')
                ->where('is_cancelled', false)
                ->exists();
            if ($relatedReturns) {
                $err = "Cannot cancel issue {$transaction->transaction_id}: returns already exist for this motor & lot. Cancel those returns first, then cancel the issue.";
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err);
            }
        }

        return DB::transaction(function () use ($request, $transaction, $data) {
            $lot = MaterialLot::lockForUpdate()->find($transaction->material_lot_id);
            if (!$lot) {
                $err = 'Material lot for this transaction no longer exists.';
                if ($request->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                return back()->with('error', $err);
            }

            $qty = (float) $transaction->quantity;

            // Reverse stock effect based on original type
            // issue stores negative qty; return/inward/adjustment store signed qty
            if ($transaction->type === 'issue') {
                $lot->current_weight += abs($qty); // put stock back
            } elseif (in_array($transaction->type, ['return', 'inward'], true)) {
                $newBal = $lot->current_weight - abs($qty);
                if ($newBal < -0.0001) {
                    $err = 'Cannot cancel: reversing this transaction would make lot balance negative.';
                    if ($request->wantsJson()) {
                        return response()->json(['message' => $err], 422);
                    }
                    return back()->with('error', $err);
                }
                $lot->current_weight = max(0, $newBal);
            } elseif (in_array($transaction->type, ['adjustment', 'scrap'], true)) {
                $newBal = $lot->current_weight - $qty; // undo the signed delta
                if ($newBal < -0.0001) {
                    $err = 'Cannot cancel: reversing this adjustment would make lot balance negative.';
                    if ($request->wantsJson()) {
                        return response()->json(['message' => $err], 422);
                    }
                    return back()->with('error', $err);
                }
                $lot->current_weight = max(0, $newBal);
            }

            $lot->save();

            $transaction->is_cancelled = true;
            $transaction->cancelled_by = Auth::id();
            $transaction->cancelled_at = Carbon::now();
            $transaction->cancellation_reason = $data['cancellation_reason'];
            $transaction->save();

            AuditService::log(
                action: 'stock_transaction_cancel',
                module: 'inventory',
                recordType: StockTransaction::class,
                recordId: $transaction->id,
                oldValues: ['is_cancelled' => false],
                newValues: [
                    'is_cancelled' => true,
                    'cancellation_reason' => $data['cancellation_reason'],
                    'lot_balance_after_cancel' => $lot->current_weight,
                ]
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => "Transaction {$transaction->transaction_id} cancelled. History preserved.",
                    'transaction' => $transaction->fresh(),
                ]);
            }

            return back()->with('success', "Transaction {$transaction->transaction_id} cancelled. Original record kept for audit.");
        });
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}

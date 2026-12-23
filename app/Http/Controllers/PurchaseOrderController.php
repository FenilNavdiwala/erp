<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        $orders = PurchaseOrder::with('supplier')->orderByDesc('id')->paginate(25);
        return view('purchase_orders.index', compact('orders'));
    }

    public function create(): View
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $materials = Material::where('is_active', true)->orderBy('name')->get();
        return view('purchase_orders.create', compact('suppliers', 'materials'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'po_date' => ['required', 'date'],
            'bill_number' => ['nullable', 'string', 'max:50'],
            'bill_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.material_id' => ['nullable', 'exists:materials,id'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = [];
        foreach ($request->input('lines', []) as $row) {
            if (empty($row['material_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                continue;
            }
            $material = Material::find($row['material_id']);
            $qty = (float) $row['quantity'];
            $rate = (float) ($row['rate'] ?? 0);
            $lines[] = [
                'material_id' => $material->id,
                'quantity' => $qty,
                'received_quantity' => 0,
                'unit' => $material->unit,
                'rate' => $rate,
                'amount' => round($qty * $rate, 2),
            ];
        }
        if ($lines === []) {
            return back()->with('error', 'Add at least one material line.')->withInput();
        }

        $order = DB::transaction(function () use ($data, $lines) {
            $order = PurchaseOrder::create([
                'po_number' => CodeGenerator::next('purchase_orders', 'po_number', 'PO'),
                'supplier_id' => $data['supplier_id'],
                'po_date' => $data['po_date'],
                'status' => 'ordered',
                'bill_number' => $data['bill_number'] ?? null,
                'bill_date' => $data['bill_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            foreach ($lines as $line) {
                $order->items()->create($line);
                if ($line['rate'] > 0) {
                    Material::where('id', $line['material_id'])->where('unit_rate', '<=', 0)->update(['unit_rate' => $line['rate']]);
                }
            }
            AuditService::log('purchase_order_create', 'purchase_orders', PurchaseOrder::class, $order->id, null, $order->toArray());
            return $order;
        });

        return redirect()->route('purchase-orders.show', $order)->with('success', "Purchase order {$order->po_number} placed.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'items.material', 'creator']);
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        return view('purchase_orders.show', compact('purchaseOrder', 'locations'));
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if ($purchaseOrder->status === 'cancelled') {
            return back()->with('error', 'This purchase order is cancelled.');
        }

        $data = $request->validate([
            'receive' => ['required', 'array'],
            'receive.*' => ['nullable', 'numeric', 'min:0'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'bill_number' => ['nullable', 'string', 'max:50'],
            'bill_date' => ['nullable', 'date'],
        ]);

        $receivedAny = false;
        try {
            DB::transaction(function () use ($purchaseOrder, $data, &$receivedAny) {
            if (!empty($data['bill_number'])) {
                $purchaseOrder->bill_number = $data['bill_number'];
            }
            if (!empty($data['bill_date'])) {
                $purchaseOrder->bill_date = $data['bill_date'];
            }
            $purchaseOrder->save();

            foreach ($purchaseOrder->items as $item) {
                $qty = (float) ($data['receive'][$item->id] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                if ($qty - $item->remaining() > 0.0001) {
                    throw new \RuntimeException("{$item->material?->name} receive quantity is above the remaining order.");
                }
                $this->receiveItem($purchaseOrder, $item, $qty, $data['location_id'] ?? null);
                $receivedAny = true;
            }

            if (!$receivedAny) {
                throw new \RuntimeException('Enter a quantity for at least one line.');
            }

            $purchaseOrder->refreshReceiptStatus();
            }, 3);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Receipt posted to stock and matched to this purchase order.');
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if ((float) $purchaseOrder->items()->sum('received_quantity') > 0) {
            return back()->with('error', 'This order already has receipts and cannot be cancelled.');
        }
        $purchaseOrder->status = 'cancelled';
        $purchaseOrder->save();
        return back()->with('success', 'Purchase order cancelled.');
    }

    private function receiveItem(PurchaseOrder $order, PurchaseOrderItem $item, float $qty, ?int $locationId): void
    {
        $lotNumber = CodeGenerator::next('material_lots', 'lot_number', 'LOT');
        $lot = MaterialLot::create([
            'material_id' => $item->material_id,
            'lot_number' => $lotNumber,
            'barcode' => "BC-{$lotNumber}",
            'supplier_id' => $order->supplier_id,
            'purchase_reference' => $order->po_number,
            'purchase_order_item_id' => $item->id,
            'opening_weight' => $qty,
            'current_weight' => $qty,
            'unit_rate' => $item->rate,
            'location_id' => $locationId,
            'inward_date' => now(),
            'received_by' => Auth::id(),
            'is_active' => true,
        ]);

        StockTransaction::create([
            'transaction_id' => StockTransaction::nextTransactionId(),
            'type' => 'inward',
            'material_lot_id' => $lot->id,
            'material_id' => $item->material_id,
            'quantity' => $qty,
            'balance_after' => $qty,
            'reference_document' => $order->po_number,
            'remarks' => 'Received against ' . $order->po_number . ($order->bill_number ? ' / bill ' . $order->bill_number : ''),
            'performed_by' => Auth::id(),
            'transaction_date' => now(),
        ]);

        $item->update([
            'received_quantity' => round((float) $item->received_quantity + $qty, 3),
        ]);

        if ((float) $item->rate > 0) {
            Material::where('id', $item->material_id)->update(['unit_rate' => $item->rate]);
        }
    }
}

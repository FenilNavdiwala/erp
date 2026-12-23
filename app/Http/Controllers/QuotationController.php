<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Material;
use App\Models\Motor;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\VendorWorkPrice;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use App\Services\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(): View
    {
        $quotations = Quotation::with(['customer', 'motor'])->orderByDesc('id')->paginate(25);
        return view('quotations.index', compact('quotations'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $motors = Motor::with('customer')->orderByDesc('id')->limit(200)->get();
        $materials = Material::where('is_active', true)->orderBy('name')->get();
        $motor = $request->filled('motor_id') ? Motor::with('customer', 'jobCard')->find($request->motor_id) : null;

        return view('quotations.create', compact('customers', 'motors', 'materials', 'motor'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDocument($request);
        $lines = $this->linesFrom($request);
        $labour = (float) ($data['labour_amount'] ?? 0);
        if ($lines === [] && $labour <= 0) {
            return back()->with('error', 'Add at least one line or a labour amount.')->withInput();
        }

        $quotation = DB::transaction(function () use ($data, $lines, $labour, $request) {
            $materialAmount = array_sum(array_column($lines, 'amount'));
            $totals = Money::totals($materialAmount + $labour, (float) ($data['gst_percent'] ?? config('erp.default_gst_percent')));
            $motor = !empty($data['motor_id']) ? Motor::with('jobCard')->find($data['motor_id']) : null;

            $quotation = Quotation::create([
                'quotation_no' => CodeGenerator::next('quotations', 'quotation_no', 'QT'),
                'customer_id' => $motor?->customer_id ?? $data['customer_id'],
                'motor_id' => $motor?->id,
                'job_card_id' => $motor?->jobCard?->id,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'status' => 'draft',
                'labour_amount' => $labour,
                'taxable_amount' => $totals['taxable_amount'],
                'gst_percent' => $totals['gst_percent'],
                'gst_amount' => $totals['gst_amount'],
                'total' => $totals['total'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($lines as $line) {
                $quotation->items()->create($line);
            }

            AuditService::log('quotation_create', 'quotations', Quotation::class, $quotation->id, null, $quotation->toArray());
            return $quotation;
        });

        if ($quotation->jobCard) {
            \App\Services\RepairWorkDetailsConfig::syncProcessActivities($quotation->jobCard);
        }

        return redirect()->route('quotations.show', $quotation)->with('success', "Quotation {$quotation->quotation_no} created.");
    }

    public function show(Quotation $quotation): View
    {
        if ($quotation->status === 'draft' && $quotation->supplier_id) {
            $this->refreshDraftRatesFromPrelist($quotation);
        }

        $quotation->load(['customer', 'supplier', 'motor', 'jobCard', 'items.material', 'items.vendorWorkPrice', 'creator']);
        $motorTypes = \App\Services\MotorChecklistConfig::motorTypes();
        return view('quotations.show', compact('quotation', 'motorTypes'));
    }

    public function print(Quotation $quotation): View
    {
        $quotation->load(['customer', 'supplier', 'motor', 'jobCard', 'items']);
        $motorTypes = \App\Services\MotorChecklistConfig::motorTypes();
        return view('prints.quotation', compact('quotation', 'motorTypes'));
    }

    public function pdf(Quotation $quotation): Response
    {
        $quotation->load(['customer', 'supplier', 'motor', 'jobCard', 'items']);
        $motorTypes = \App\Services\MotorChecklistConfig::motorTypes();
        $pdf = Pdf::loadView('prints.quotation_pdf', compact('quotation', 'motorTypes'))
            ->setPaper('a4', 'landscape');

        return $pdf->download($quotation->quotation_no . '.pdf');
    }

    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'fir_ref_no' => ['nullable', 'string', 'max:60'],
            'customer_ref_no' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:255'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'labour_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'lines' => ['nullable', 'array'],
            'lines.*.category' => ['nullable', 'string', 'max:50'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.fir_observation' => ['nullable', 'string', 'max:255'],
            'lines.*.work_type' => ['nullable', 'string', 'max:60'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.remarks' => ['nullable', 'string', 'max:255'],
            'lines.*.material_id' => ['nullable', 'exists:materials,id'],
            'lines.*.vendor_work_price_id' => ['nullable', 'exists:vendor_work_prices,id'],
        ]);

        $supplierId = $quotation->supplier_id ? (int) $quotation->supplier_id : null;
        $lines = $this->applyVendorPricing($this->linesFrom($request), $supplierId);
        $labour = (float) ($data['labour_amount'] ?? 0);

        DB::transaction(function () use ($quotation, $data, $lines, $labour) {
            $itemsTotal = array_sum(array_column($lines, 'amount'));
            $totals = Money::totals($itemsTotal + $labour, (float) $data['gst_percent']);

            $quotation->update([
                'fir_ref_no' => $data['fir_ref_no'] ?? $quotation->fir_ref_no,
                'customer_ref_no' => $data['customer_ref_no'] ?? $quotation->customer_ref_no,
                'subject' => $data['subject'] ?? $quotation->subject,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'labour_amount' => $labour,
                'taxable_amount' => $totals['taxable_amount'],
                'gst_percent' => $totals['gst_percent'],
                'gst_amount' => $totals['gst_amount'],
                'total' => $totals['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $quotation->items()->delete();
            foreach ($lines as $line) {
                $quotation->items()->create($line);
            }

            AuditService::log('quotation_update', 'quotations', Quotation::class, $quotation->id, null, $quotation->toArray());
        });

        return redirect()->route('quotations.index')
            ->with('success', "Quotation {$quotation->quotation_no} updated.");
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:draft,sent,approved,rejected'],
        ]);
        $quotation->status = $data['status'];
        $quotation->save();

        AuditService::log('quotation_status', 'quotations', Quotation::class, $quotation->id, null, ['status' => $quotation->status]);

        return back()->with('success', "Quotation marked {$quotation->status}.");
    }

    private function validateDocument(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'motor_id' => ['nullable', 'exists:motors,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'labour_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'lines' => ['nullable', 'array'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
            'lines.*.material_id' => ['nullable', 'exists:materials,id'],
            'lines.*.vendor_work_price_id' => ['nullable', 'exists:vendor_work_prices,id'],
        ]);
    }

    private function linesFrom(Request $request): array
    {
        $lines = [];
        foreach ($request->input('lines', []) as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            $qty = (float) ($row['quantity'] ?? 0);
            if ($description === '' || $qty <= 0) {
                continue;
            }
            $rate = (float) ($row['rate'] ?? 0);
            $lines[] = [
                'material_id' => !empty($row['material_id']) ? $row['material_id'] : null,
                'vendor_work_price_id' => !empty($row['vendor_work_price_id']) ? (int) $row['vendor_work_price_id'] : null,
                'category' => !empty($row['category']) ? trim((string) $row['category']) : null,
                'description' => $description,
                'fir_observation' => !empty($row['fir_observation']) ? trim((string) $row['fir_observation']) : null,
                'work_type' => !empty($row['work_type']) ? trim((string) $row['work_type']) : null,
                'quantity' => $qty,
                'unit' => $row['unit'] ?: 'nos',
                'rate' => $rate,
                'amount' => round($qty * $rate, 2),
                'remarks' => !empty($row['remarks']) ? trim((string) $row['remarks']) : null,
            ];
        }
        return $lines;
    }

    private function refreshDraftRatesFromPrelist(Quotation $quotation): void
    {
        $quotation->loadMissing('items');
        foreach ($quotation->items as $item) {
            if (!$item->vendor_work_price_id) {
                continue;
            }
            $price = VendorWorkPrice::where('supplier_id', $quotation->supplier_id)
                ->where('is_active', true)
                ->find($item->vendor_work_price_id);
            $price?->syncDraftQuotationRates();
        }
        $quotation->refresh();
    }

    private function applyVendorPricing(array $lines, ?int $supplierId): array
    {
        if (!$supplierId) {
            return $lines;
        }

        foreach ($lines as &$line) {
            $priceId = $line['vendor_work_price_id'] ?? null;
            $price = $priceId
                ? VendorWorkPrice::where('supplier_id', $supplierId)->find($priceId)
                : null;
            if (!$price) {
                throw ValidationException::withMessages([
                    'lines' => 'Every work item in a vendor quotation must use a pre-listed item for the selected vendor.',
                ]);
            }

            $line['category'] = $price->category;
            $line['description'] = $price->description;
            $line['work_type'] = $price->work_type;
            $line['quantity'] = (float) $price->quantity;
            $line['unit'] = $price->unit;
            $line['rate'] = (float) $price->rate;
            $line['amount'] = round($line['quantity'] * $line['rate'], 2);
        }
        unset($line);

        return $lines;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Motor;
use App\Models\Payment;
use App\Models\Quotation;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use App\Services\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::with(['customer', 'motor', 'payments'])->orderByDesc('id')->paginate(25);
        $issued = Invoice::where('status', '!=', 'cancelled');
        $summary = [
            'billed' => (float) (clone $issued)->sum('total'),
            'material' => (float) (clone $issued)->sum('material_amount'),
            'labour' => (float) (clone $issued)->sum('labour_amount'),
            'received' => (float) Payment::sum('amount'),
        ];
        $summary['outstanding'] = round(max(0, $summary['billed'] - $summary['received']), 2);
        $summary['margin'] = round($summary['billed'] - $summary['material'] - ((float) (clone $issued)->sum('gst_amount')), 2);

        return view('invoices.index', compact('invoices', 'summary'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $motors = Motor::with('customer', 'jobCard')->orderByDesc('id')->limit(200)->get();
        $motor = $request->filled('motor_id') ? Motor::with('customer', 'jobCard')->find($request->motor_id) : null;
        $lines = [];
        $labour = 0;
        $quotation = null;

        if ($motor) {
            foreach ($motor->consumptionRows() as $row) {
                if (($row['consumed'] ?? 0) <= 0) {
                    continue;
                }
                $lines[] = [
                    'description' => trim(($row['material'] ?? 'Material') . ' ' . ($row['swg'] ? 'SWG ' . $row['swg'] : '') . ' / ' . ($row['lot'] ?? '')),
                    'quantity' => $row['consumed'],
                    'unit' => $row['unit'] ?? 'kg',
                    'rate' => $row['rate'] ?? 0,
                    'material_id' => $row['material_id'] ?? null,
                    'line_type' => 'material',
                ];
            }
            $quotation = Quotation::where('motor_id', $motor->id)->where('status', 'approved')->latest('id')->first();
            $labour = (float) ($quotation->labour_amount ?? 0);
        }

        return view('invoices.create', compact('customers', 'motors', 'motor', 'lines', 'labour', 'quotation'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'motor_id' => ['nullable', 'exists:motors,id'],
            'invoice_date' => ['required', 'date'],
            'labour_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'lines' => ['nullable', 'array'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
            'lines.*.material_id' => ['nullable', 'exists:materials,id'],
            'lines.*.line_type' => ['nullable', 'in:material,labour,other'],
        ]);

        $lines = [];
        foreach ($request->input('lines', []) as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            $qty = (float) ($row['quantity'] ?? 0);
            if ($description === '' || $qty <= 0) {
                continue;
            }
            $rate = (float) ($row['rate'] ?? 0);
            $type = $row['line_type'] ?? 'material';
            $lines[] = [
                'material_id' => !empty($row['material_id']) ? $row['material_id'] : null,
                'line_type' => $type,
                'description' => $description,
                'quantity' => $qty,
                'unit' => $row['unit'] ?: 'nos',
                'rate' => $rate,
                'amount' => round($qty * $rate, 2),
            ];
        }

        $labour = (float) ($data['labour_amount'] ?? 0);
        if ($lines === [] && $labour <= 0) {
            return back()->with('error', 'Add material lines or a labour charge before issuing the invoice.')->withInput();
        }

        $invoice = DB::transaction(function () use ($data, $lines, $labour) {
            $materialAmount = 0;
            foreach ($lines as $line) {
                if ($line['line_type'] === 'material') {
                    $materialAmount += $line['amount'];
                }
            }
            $totals = Money::totals($materialAmount + $labour, (float) ($data['gst_percent'] ?? config('erp.default_gst_percent')));
            $motor = !empty($data['motor_id']) ? Motor::with('jobCard')->find($data['motor_id']) : null;
            $quotation = $motor
                ? Quotation::where('motor_id', $motor->id)->where('status', 'approved')->latest('id')->first()
                : null;

            $invoice = Invoice::create([
                'invoice_no' => CodeGenerator::next('invoices', 'invoice_no', 'INV'),
                'customer_id' => $motor?->customer_id ?? $data['customer_id'],
                'motor_id' => $motor?->id,
                'job_card_id' => $motor?->jobCard?->id,
                'quotation_id' => $quotation?->id,
                'invoice_date' => $data['invoice_date'],
                'status' => 'issued',
                'labour_amount' => $labour,
                'material_amount' => round($materialAmount, 2),
                'taxable_amount' => $totals['taxable_amount'],
                'gst_percent' => $totals['gst_percent'],
                'gst_amount' => $totals['gst_amount'],
                'total' => $totals['total'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            if ($labour > 0) {
                $invoice->items()->create([
                    'line_type' => 'labour',
                    'description' => 'Labour and workshop charges',
                    'quantity' => 1,
                    'unit' => 'job',
                    'rate' => $labour,
                    'amount' => $labour,
                ]);
            }
            foreach ($lines as $line) {
                $invoice->items()->create($line);
            }

            AuditService::log('invoice_create', 'invoices', Invoice::class, $invoice->id, null, $invoice->toArray());
            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} issued.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['customer', 'motor', 'jobCard', 'items', 'payments.receiver', 'quotation']);
        return view('invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['customer', 'motor', 'items', 'payments']);
        return view('prints.invoice', compact('invoice'));
    }

    public function storePayment(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'cancelled') {
            return back()->with('error', 'This invoice is cancelled.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'mode' => ['required', 'in:cash,upi,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        if ((float) $data['amount'] - $invoice->balance() > 0.05) {
            return back()->with('error', 'Payment is higher than the outstanding balance of ₹' . number_format($invoice->balance(), 2) . '.')->withInput();
        }

        DB::transaction(function () use ($data, $invoice) {
            $payment = Payment::create([
                'payment_no' => CodeGenerator::next('payments', 'payment_no', 'PAY'),
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => Auth::id(),
            ]);
            $invoice->refreshPaymentStatus();
            AuditService::log('payment_record', 'invoices', Payment::class, $payment->id, null, $payment->toArray());
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        if ($invoice->paidAmount() > 0) {
            return back()->with('error', 'Invoices with payments cannot be cancelled. Record an adjustment outside this invoice.');
        }
        $invoice->status = 'cancelled';
        $invoice->save();
        return back()->with('success', 'Invoice cancelled.');
    }
}

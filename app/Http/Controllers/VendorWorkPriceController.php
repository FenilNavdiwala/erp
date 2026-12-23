<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\VendorWorkPrice;
use App\Services\AuditService;
use App\Services\RepairWorkDetailsConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorWorkPriceController extends Controller
{
    public function index(): View
    {
        $vendors = Supplier::orderBy('name')->get(['id', 'name', 'is_active']);
        $prices = VendorWorkPrice::with('supplier')
            ->withCount('quotationItems')
            ->orderBy('supplier_id')
            ->orderBy('category')
            ->orderBy('description')
            ->get();
        $categories = RepairWorkDetailsConfig::quotationCategories();

        return view('vendor_work_prices.index', compact('vendors', 'prices', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $supplier = Supplier::where('is_active', true)->findOrFail($data['supplier_id']);

        $price = VendorWorkPrice::create([
            ...$data,
            'supplier_id' => $supplier->id,
            'created_by' => $request->user()->id,
        ]);

        AuditService::log(
            action: 'create',
            module: 'vendor_work_prices',
            recordType: VendorWorkPrice::class,
            recordId: $price->id,
            newValues: $price->toArray()
        );

        return redirect()->route('vendor-work-prices.index')->with('success', 'Vendor work price added to the pre-list.');
    }

    public function update(Request $request, VendorWorkPrice $vendorWorkPrice): RedirectResponse
    {
        $data = $this->validated($request, $vendorWorkPrice);
        $supplier = Supplier::findOrFail($data['supplier_id']);
        $oldValues = $vendorWorkPrice->toArray();
        $vendorWorkPrice->update([
            ...$data,
            'supplier_id' => $supplier->id,
        ]);
        $vendorWorkPrice->syncDraftQuotationRates();

        AuditService::log(
            action: 'update',
            module: 'vendor_work_prices',
            recordType: VendorWorkPrice::class,
            recordId: $vendorWorkPrice->id,
            oldValues: $oldValues,
            newValues: $vendorWorkPrice->toArray()
        );

        return redirect()->route('vendor-work-prices.index')->with('success', 'Vendor work pre-list updated.');
    }

    public function destroy(VendorWorkPrice $vendorWorkPrice): RedirectResponse
    {
        if ($vendorWorkPrice->quotationItems()->exists()) {
            return back()->with('error', 'This pre-list item is used by a quotation and cannot be deleted. Deactivate it instead.');
        }

        $oldValues = $vendorWorkPrice->toArray();
        $vendorWorkPrice->delete();
        AuditService::log(
            action: 'delete',
            module: 'vendor_work_prices',
            recordType: VendorWorkPrice::class,
            recordId: $vendorWorkPrice->id,
            oldValues: $oldValues
        );

        return redirect()->route('vendor-work-prices.index')->with('success', 'Vendor work pre-list item deleted.');
    }

    private function validated(Request $request, ?VendorWorkPrice $price = null): array
    {
        $request->merge(['description' => trim((string) $request->input('description'))]);
        $supplierId = (int) $request->input('supplier_id');
        $category = (string) $request->input('category');

        $uniqueDescription = Rule::unique('vendor_work_prices', 'description')
            ->where(fn ($query) => $query->where('supplier_id', $supplierId)->where('category', $category));
        if ($price) {
            $uniqueDescription->ignore($price->id);
        }

        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'category' => ['required', Rule::in(array_keys(RepairWorkDetailsConfig::quotationCategories()))],
            'description' => [
                'required',
                'string',
                'max:255',
                $uniqueDescription,
            ],
            'work_type' => ['nullable', 'string', 'max:60'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit' => ['required', 'string', 'max:20'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['description'] = trim($data['description']);
        $data['work_type'] = isset($data['work_type']) && trim($data['work_type']) !== ''
            ? trim($data['work_type'])
            : null;
        $data['unit'] = trim($data['unit']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}

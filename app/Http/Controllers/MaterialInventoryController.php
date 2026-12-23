<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Reason;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CodeGenerator;
use App\Support\OrganizationContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialInventoryController extends Controller
{
    public function index(): View
    {
        $user = $this->currentUser();

        return view('inventory.hub', [
            'canManageCategories' => $user?->isSuperAdmin() || $user?->hasPermission('categories.manage') || $user?->hasPermission('categories.add'),
            'canManageMaterials' => $user?->isSuperAdmin() || $user?->hasPermission('materials.manage') || $user?->hasPermission('materials.add'),
            'canStockIn' => $user?->isSuperAdmin() || $user?->hasPermission('materials.inward'),
            'canStockOut' => $user?->isSuperAdmin() || $user?->hasPermission('materials.issue'),
            'canAdjust' => $user?->isSuperAdmin() || $user?->hasPermission('materials.adjust'),
            'canSeeRates' => $user?->isSuperAdmin() ?? false,
            'locations' => $this->scoped(Location::query())->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'suppliers' => $this->scoped(Supplier::query())->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'reasons' => $this->scoped(Reason::query())->whereIn('type', ['adjustment', 'scrap'])->where('is_active', true)->orderBy('description')->get(['id', 'type', 'description']),
            'motors' => $this->scoped(Motor::query())->whereNotIn('status', ['DISPATCHED', 'CANCELLED'])->orderByDesc('id')->limit(100)->get(['id', 'motor_id']),
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        $materials = $this->stockMaterials()->get();
        $rows = $materials->map(fn (Material $material) => $this->stockRow($material));

        $categories = $this->scoped(MaterialCategory::query())
            ->mains()
            ->where('is_active', true)
            ->with(['children' => function ($q) {
                $this->applyOrg($q);
                $q->where('is_active', true)->orderBy('name');
            }])
            ->orderBy('name')
            ->get()
            ->map(function (MaterialCategory $category) use ($rows) {
                $childIds = $category->children->pluck('id');
                $categoryRows = $rows->filter(function (array $row) use ($category, $childIds) {
                    return (int) $row['category_id'] === (int) $category->id
                        || $childIds->contains($row['subcategory_id']);
                });

                return [
                    'id' => $category->id,
                    'code' => $category->code,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $this->categoryIcon($category),
                    'subcategory_count' => $category->children->count(),
                    'material_count' => $categoryRows->count(),
                    'available_stock' => round($categoryRows->sum('available_stock'), 3),
                    'stock_value' => round($categoryRows->sum('total_stock_value'), 2),
                    'low_stock_count' => $categoryRows->whereIn('stock_status', ['LOW', 'OUT'])->count(),
                    'subcategories' => $category->children->map(function (MaterialCategory $child) use ($rows) {
                        $childRows = $rows->where('subcategory_id', $child->id);

                        return [
                            'id' => $child->id,
                            'name' => $child->name,
                            'material_count' => $childRows->count(),
                            'available_stock' => round($childRows->sum('available_stock'), 3),
                            'low_stock_count' => $childRows->whereIn('stock_status', ['LOW', 'OUT'])->count(),
                        ];
                    })->values(),
                ];
            })
            ->values();

        $lowStock = $rows->filter(fn (array $row) => in_array($row['stock_status'], ['LOW', 'OUT'], true))->values();

        return response()->json([
            'summary' => [
                'materials' => $rows->count(),
                'available_stock' => round($rows->sum('available_stock'), 3),
                'stock_value' => round($rows->sum('total_stock_value'), 2),
                'low_stock' => $lowStock->count(),
                'categories' => $categories->count(),
            ],
            'categories' => $categories,
            'low_stock' => $lowStock,
            'can_see_rates' => $this->currentUser()?->isSuperAdmin() ?? false,
        ]);
    }

    public function stock(Request $request): JsonResponse
    {
        $query = $this->stockMaterials(true);

        if ($request->filled('subcategory_id')) {
            $subcategoryId = (int) $request->subcategory_id;
            $query->where(function (Builder $inner) use ($subcategoryId) {
                $inner->where('subcategory_id', $subcategoryId)
                    ->orWhere('category_id', $subcategoryId);
            });
        } elseif ($request->filled('category_id')) {
            $categoryId = (int) $request->category_id;
            $childIds = $this->scoped(MaterialCategory::query())->where('parent_id', $categoryId)->pluck('id');
            $query->where(function (Builder $inner) use ($categoryId, $childIds) {
                $inner->where('category_id', $categoryId)
                    ->orWhereIn('subcategory_id', $childIds)
                    ->orWhereIn('category_id', $childIds);
            });
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('swg_gauge', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        } elseif ($request->input('status', 'active') === 'active') {
            $query->where('is_active', true);
        }

        $rows = $query->orderBy('name')->get()->map(function ($material) {
            /** @var Material $material */
            return $this->stockRow($material, true);
        });

        if ($request->filled('stock_status')) {
            $rows = $rows->where('stock_status', strtoupper($request->stock_status))->values();
        }

        return response()->json([
            'rows' => $rows->values(),
            'can_see_rates' => $this->currentUser()?->isSuperAdmin() ?? false,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        /** @var Builder<StockTransaction> $query */
        $query = $this->scoped(StockTransaction::query())
            ->with([
                'material' => fn ($q) => $this->applyOrg($q),
                'lot' => function ($q) {
                    $this->applyOrg($q);
                    $q->with(['location' => fn ($lq) => $this->applyOrg($lq)]);
                },
                'performer',
            ])
            ->orderByDesc('id');

        if ($request->filled('material_id')) {
            $query->where('material_id', (int) $request->material_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $transactions = $query->limit(80)->get()->map(function ($txn) {
            /** @var StockTransaction $txn */
            return [
                'id' => $txn->id,
                'transaction_id' => $txn->transaction_id,
                'type' => $txn->type,
                'material' => $txn->material?->name,
                'lot_number' => $txn->lot?->lot_number,
                'location' => $txn->lot?->location?->name,
                'quantity' => (float) $txn->quantity,
                'balance_after' => (float) $txn->balance_after,
                'remarks' => $txn->remarks,
                'performed_by' => $txn->performer?->name,
                'transaction_date' => optional($txn->transaction_date)->format('d M Y H:i'),
                'is_cancelled' => (bool) $txn->is_cancelled,
            ];
        });

        return response()->json(['transactions' => $transactions]);
    }

    public function barcode(string $code): JsonResponse
    {
        $lot = $this->scoped(MaterialLot::query())
            ->with([
                'material' => function ($q) {
                    $this->applyOrg($q);
                    $q->with([
                        'category' => fn ($cq) => $this->applyOrg($cq),
                        'subcategory' => fn ($sq) => $this->applyOrg($sq),
                    ]);
                },
                'location' => fn ($q) => $this->applyOrg($q),
            ])
            ->where(function (Builder $query) use ($code) {
                $query->where('barcode', $code)->orWhere('lot_number', $code);
            })
            ->first();

        if (! $lot) {
            $material = $this->stockMaterials(true)
                ->where(function (Builder $query) use ($code) {
                    $query->where('code', $code)->orWhere('name', $code);
                })
                ->first();

            if (! $material) {
                return response()->json(['message' => 'No material or lot matched that barcode.'], 404);
            }

            return response()->json([
                'type' => 'material',
                'material' => $this->stockRow($material, true),
            ]);
        }

        $material = $this->stockMaterials(true)->find($lot->material_id);
        if (! $material) {
            return response()->json(['message' => 'No material or lot matched that barcode.'], 404);
        }

        return response()->json([
            'type' => 'lot',
            'lot' => [
                'id' => $lot->id,
                'lot_number' => $lot->lot_number,
                'barcode' => $lot->barcode,
                'current_weight' => (float) $lot->current_weight,
                'location' => $lot->location?->name,
                'material' => $this->stockRow($material, true),
            ],
        ]);
    }

    public function stockIn(Request $request): JsonResponse
    {
        $this->authorizePermission('materials.inward');

        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'purchase_reference' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
        ]);

        $lot = DB::transaction(function () use ($data) {
            $lotNumber = CodeGenerator::next('material_lots', 'lot_number', 'LOT');
            $lot = MaterialLot::create([
                'material_id' => $data['material_id'],
                'lot_number' => $lotNumber,
                'barcode' => 'BC-'.$lotNumber,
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
                'remarks' => $data['remarks'] ?? 'Stock in from inventory hub',
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            if (! empty($data['unit_rate']) && $this->currentUser()?->isSuperAdmin()) {
                $material = $this->scoped(Material::query())->find($lot->material_id);
                if ($material) {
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

            return $lot;
        }, 3);

        return response()->json([
            'message' => "Stock in recorded. Lot {$lot->lot_number} created.",
            'lot' => $lot,
        ], 201);
    }

    public function stockOut(Request $request): JsonResponse
    {
        $this->authorizePermission('materials.issue');

        $data = $request->validate([
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'motor_id' => ['nullable', 'exists:motors,id'],
            'remarks' => ['nullable', 'string'],
        ]);

        $txn = DB::transaction(function () use ($data) {
            $lot = $this->scoped(MaterialLot::query())->lockForUpdate()->findOrFail($data['material_lot_id']);
            $qty = (float) $data['quantity'];

            if ((float) $lot->current_weight < $qty) {
                abort(response()->json([
                    'message' => "Insufficient stock. Available: {$lot->current_weight}.",
                ], 422));
            }

            $lot->current_weight = (float) $lot->current_weight - $qty;
            $lot->save();

            $txn = StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'issue',
                'material_lot_id' => $lot->id,
                'material_id' => $lot->material_id,
                'motor_id' => $data['motor_id'] ?? null,
                'quantity' => -$qty,
                'balance_after' => $lot->current_weight,
                'remarks' => $data['remarks'] ?? 'Stock out from inventory hub',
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

            return $txn;
        });

        return response()->json([
            'message' => 'Stock out recorded successfully.',
            'transaction' => $txn,
        ], 201);
    }

    public function transfer(Request $request): JsonResponse
    {
        $this->authorizeAny(['materials.adjust', 'materials.inward']);

        $data = $request->validate([
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'to_location_id' => ['required', 'exists:locations,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'remarks' => ['nullable', 'string'],
        ]);

        $result = DB::transaction(function () use ($data) {
            $source = $this->scoped(MaterialLot::query())->lockForUpdate()->findOrFail($data['material_lot_id']);
            $qty = (float) $data['quantity'];

            if ((int) $source->location_id === (int) $data['to_location_id']) {
                abort(response()->json(['message' => 'Choose a different destination location.'], 422));
            }
            if ((float) $source->current_weight < $qty) {
                abort(response()->json(['message' => "Insufficient stock. Available: {$source->current_weight}."], 422));
            }

            $source->current_weight = (float) $source->current_weight - $qty;
            $source->save();

            $destination = $this->scoped(MaterialLot::query())
                ->where('material_id', $source->material_id)
                ->where('location_id', $data['to_location_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (! $destination) {
                $lotNumber = CodeGenerator::next('material_lots', 'lot_number', 'LOT');
                $destination = MaterialLot::create([
                    'material_id' => $source->material_id,
                    'lot_number' => $lotNumber,
                    'barcode' => 'BC-'.$lotNumber,
                    'supplier_id' => $source->supplier_id,
                    'unit_rate' => $source->unit_rate,
                    'opening_weight' => $qty,
                    'current_weight' => $qty,
                    'location_id' => $data['to_location_id'],
                    'inward_date' => now(),
                    'received_by' => Auth::id(),
                    'is_active' => true,
                ]);
            } else {
                $destination->current_weight = (float) $destination->current_weight + $qty;
                $destination->save();
            }

            $remarks = $data['remarks'] ?? 'Stock transfer';
            StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'transfer',
                'material_lot_id' => $source->id,
                'material_id' => $source->material_id,
                'quantity' => -$qty,
                'balance_after' => $source->current_weight,
                'remarks' => $remarks.' (out)',
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);
            StockTransaction::create([
                'transaction_id' => StockTransaction::nextTransactionId(),
                'type' => 'transfer',
                'material_lot_id' => $destination->id,
                'material_id' => $destination->material_id,
                'quantity' => $qty,
                'balance_after' => $destination->current_weight,
                'remarks' => $remarks.' (in)',
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
            ]);

            AuditService::log(
                action: 'stock_transfer',
                module: 'inventory',
                recordType: MaterialLot::class,
                recordId: $source->id,
                newValues: [
                    'from_lot' => $source->lot_number,
                    'to_lot' => $destination->lot_number,
                    'quantity' => $qty,
                    'to_location_id' => $data['to_location_id'],
                ]
            );

            return [$source, $destination];
        }, 3);

        return response()->json([
            'message' => 'Stock transferred successfully.',
            'from_lot' => $result[0]->lot_number,
            'to_lot' => $result[1]->lot_number,
        ], 201);
    }

    public function adjust(Request $request): JsonResponse
    {
        $this->authorizePermission('materials.adjust');

        $data = $request->validate([
            'material_lot_id' => ['required', 'exists:material_lots,id'],
            'type' => ['required', 'in:adjustment,scrap'],
            'quantity' => ['required', 'numeric'],
            'reason_id' => ['required', 'exists:reasons,id'],
            'remarks' => ['required', 'string'],
        ]);

        $txn = DB::transaction(function () use ($data) {
            $lot = $this->scoped(MaterialLot::query())->lockForUpdate()->findOrFail($data['material_lot_id']);
            $qty = (float) $data['quantity'];
            $newBalance = (float) $lot->current_weight + $qty;
            if ($newBalance < 0) {
                abort(response()->json(['message' => 'Resulting balance cannot be negative.'], 422));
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

            return $txn;
        });

        return response()->json([
            'message' => 'Stock adjustment recorded successfully.',
            'transaction' => $txn,
        ], 201);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $rows = $this->exportRows($request);
        $canSeeRates = $this->currentUser()?->isSuperAdmin() ?? false;
        $filename = 'material-inventory-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $canSeeRates) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $headers = [
                'Material Code', 'Material Name', 'Category', 'Subcategory', 'Specification', 'Unit',
                'Opening Stock', 'Received Quantity', 'Issued Quantity', 'Available Stock',
                'Minimum Stock',
            ];
            if ($canSeeRates) {
                $headers[] = 'Unit Price';
                $headers[] = 'Total Stock Value';
            }
            $headers[] = 'Stock Status';
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                $line = [
                    $row['code'], $row['name'], $row['category'], $row['subcategory'], $row['specification'], $row['unit'],
                    $row['opening_stock'], $row['received_quantity'], $row['issued_quantity'], $row['available_stock'],
                    $row['minimum_stock'],
                ];
                if ($canSeeRates) {
                    $line[] = $row['unit_price'];
                    $line[] = $row['total_stock_value'];
                }
                $line[] = $row['stock_status'];
                fputcsv($handle, $line);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->exportRows($request);
        $pdf = Pdf::loadView('inventory.hub_pdf', [
            'rows' => $rows,
            'generatedAt' => now()->format('d M Y H:i'),
            'canSeeRates' => $this->currentUser()?->isSuperAdmin() ?? false,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('material-inventory-'.now()->format('Ymd-His').'.pdf');
    }

    private function exportRows(Request $request)
    {
        $query = $this->stockMaterials()->where('is_active', true);
        if ($request->filled('subcategory_id')) {
            $subcategoryId = (int) $request->subcategory_id;
            $query->where(function (Builder $inner) use ($subcategoryId) {
                $inner->where('subcategory_id', $subcategoryId)
                    ->orWhere('category_id', $subcategoryId);
            });
        } elseif ($request->filled('category_id')) {
            $categoryId = (int) $request->category_id;
            $childIds = $this->scoped(MaterialCategory::query())->where('parent_id', $categoryId)->pluck('id');
            $query->where(function (Builder $inner) use ($categoryId, $childIds) {
                $inner->where('category_id', $categoryId)
                    ->orWhereIn('subcategory_id', $childIds)
                    ->orWhereIn('category_id', $childIds);
            });
        }

        return $query->orderBy('name')->get()->map(function ($material) {
            /** @var Material $material */
            return $this->stockRow($material);
        });
    }

    private function stockRow(Material $material, bool $withLots = false): array
    {
        $lots = $material->lots->where('is_active', true);
        $available = (float) $lots->sum('current_weight');
        $opening = (float) $lots->sum('opening_weight');
        $received = (float) $this->scoped(StockTransaction::query())
            ->where('material_id', $material->id)
            ->where('type', 'inward')
            ->where('is_cancelled', false)
            ->sum('quantity');
        $issued = abs((float) $this->scoped(StockTransaction::query())
            ->where('material_id', $material->id)
            ->where('type', 'issue')
            ->where('is_cancelled', false)
            ->sum('quantity'));
        $returned = (float) $this->scoped(StockTransaction::query())
            ->where('material_id', $material->id)
            ->where('type', 'return')
            ->where('is_cancelled', false)
            ->sum('quantity');
        $netIssued = max(0, $issued - $returned);
        $unitPrice = (float) ($material->unit_rate ?? 0);
        $minimum = (float) ($material->min_stock_level ?: $material->reorder_level ?: 0);
        $reorder = (float) ($material->reorder_level ?: $minimum);
        $status = $available <= 0 ? 'OUT' : (($reorder > 0 && $available <= $reorder) || ($minimum > 0 && $available <= $minimum) ? 'LOW' : 'OK');

        $specParts = array_filter([
            $material->subcategory?->name,
            $material->swg_gauge ? 'SWG '.$material->swg_gauge : null,
            $material->diameter ? $material->diameter.' mm' : null,
            $material->description,
        ]);

        $row = [
            'id' => $material->id,
            'code' => $material->code,
            'name' => $material->name,
            'category_id' => $material->category_id,
            'subcategory_id' => $material->subcategory_id,
            'category' => $material->category?->name,
            'subcategory' => $material->subcategory?->name,
            'specification' => $specParts ? implode(' · ', $specParts) : '—',
            'unit' => $material->unit,
            'opening_stock' => round($opening, 3),
            'received_quantity' => round($received, 3),
            'issued_quantity' => round($netIssued, 3),
            'available_stock' => round($available, 3),
            'minimum_stock' => round($minimum, 3),
            'unit_price' => $this->currentUser()?->isSuperAdmin() ? round($unitPrice, 2) : null,
            'total_stock_value' => $this->currentUser()?->isSuperAdmin() ? round($available * $unitPrice, 2) : null,
            'stock_status' => $status,
            'is_active' => (bool) $material->is_active,
        ];

        if ($withLots) {
            $row['lots'] = $lots->map(fn (MaterialLot $lot) => [
                'id' => $lot->id,
                'lot_number' => $lot->lot_number,
                'barcode' => $lot->barcode,
                'location_id' => $lot->location_id,
                'location' => $lot->location?->name,
                'current_weight' => (float) $lot->current_weight,
            ])->values();
        }

        return $row;
    }

    /**
     * @return Builder<Material>
     */
    private function materialQuery(): Builder
    {
        return $this->scoped(Material::query());
    }

    /**
     * @return Builder<Material>
     */
    private function stockMaterials(bool $withLocation = false): Builder
    {
        return $this->materialQuery()->with([
            'lots' => function ($q) use ($withLocation) {
                $this->applyOrg($q);
                if ($withLocation) {
                    $q->with(['location' => fn ($lq) => $this->applyOrg($lq)]);
                }
            },
            'category' => fn ($q) => $this->applyOrg($q),
            'subcategory' => fn ($q) => $this->applyOrg($q),
        ]);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function scoped(Builder $query): Builder
    {
        $this->applyOrg($query);

        return $query;
    }

    private function applyOrg($query): void
    {
        $orgId = OrganizationContext::activeId();
        $query->withoutGlobalScope('organization');
        if ($orgId === null) {
            return;
        }

        $model = method_exists($query, 'getModel') ? $query->getModel() : $query->getRelated();
        $table = $model->getTable();
        $query->where(function ($inner) use ($orgId, $table) {
            $inner->where($table.'.organization_id', $orgId)->orWhereNull($table.'.organization_id');
        });
    }

    private function categoryIcon(MaterialCategory $category): string
    {
        return match (strtoupper((string) $category->code)) {
            'RW' => 'fa-ring',
            'INS', 'SLT' => 'fa-layer-group',
            'TAP', 'LAC' => 'fa-tape',
            'VAR' => 'fa-flask',
            'CON' => 'fa-plug',
            'SOL', 'WEL' => 'fa-fire',
            'BRU' => 'fa-broom',
            'GRP', 'MCH' => 'fa-oil-can',
            'FAST' => 'fa-screwdriver-wrench',
            'PPE' => 'fa-helmet-safety',
            'PKG' => 'fa-box',
            default => 'fa-cubes',
        };
    }

    private function authorizePermission(string $permission): void
    {
        $user = $this->currentUser();
        if (! $user || (! $user->isSuperAdmin() && ! $user->hasPermission($permission))) {
            abort(403, 'You do not have permission for this inventory action.');
        }
    }

    private function authorizeAny(array $permissions): void
    {
        $user = $this->currentUser();
        if (! $user) {
            abort(403, 'You do not have permission for this inventory action.');
        }
        if ($user->isSuperAdmin()) {
            return;
        }
        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return;
            }
        }
        abort(403, 'You do not have permission for this inventory action.');
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}

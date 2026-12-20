<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Material::with(['lots', 'category'])->orderByDesc('id');

        if ($request->filled('category')) {
            $value = (string) $request->category;
            if (ctype_digit($value)) {
                $query->where('category_id', (int) $value);
            } else {
                $query->whereHas('category', fn ($q) => $q->where('slug', $value));
            }
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('swg_gauge', 'like', "%{$s}%");
            });
        }

        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        // if $statusFilter === 'all', no condition applied

        $materials = $query->paginate(25);

        $isSuperAdmin = Auth::user()?->isSuperAdmin() ?? false;

        // Append current total stock for each material
        $materials->getCollection()->transform(function ($material) use ($isSuperAdmin) {
            $material->current_stock = $material->total_stock;
            if (!$isSuperAdmin) {
                $material->makeHidden('unit_rate');
            }
            return $material;
        });

        if ($request->wantsJson()) {
            return response()->json($materials);
        }

        return view('materials.index', compact('materials'));
    }

    public function store(Request $request): JsonResponse
    {
        $category = MaterialCategory::find($request->input('category_id'));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:material_categories,id'],
            'unit' => ['required', 'string', 'max:20'],
            'swg_gauge' => ['nullable', Rule::requiredIf(($category->slug ?? null) === 'copper'), 'string', 'max:20'],
            'diameter' => ['nullable', 'numeric', 'min:0'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'max_stock_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!Auth::user()?->isSuperAdmin()) {
            unset($data['unit_rate']);
        }

        $latestId = Material::max('id') ?? 0;
        $data['code'] = 'MAT-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);
        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $material = Material::create($data);
        $material->load('category');

        AuditService::log(
            action: 'create',
            module: 'materials',
            recordType: Material::class,
            recordId: $material->id,
            newValues: $material->toArray()
        );

        return response()->json([
            'message' => 'Material created successfully.',
            'material' => $material,
        ], 201);
    }

    public function update(Request $request, Material $material): JsonResponse
    {
        $category = MaterialCategory::find($request->input('category_id'));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:material_categories,id'],
            'unit' => ['required', 'string', 'max:20'],
            'swg_gauge' => ['nullable', Rule::requiredIf(($category->slug ?? null) === 'copper'), 'string', 'max:20'],
            'diameter' => ['nullable', 'numeric', 'min:0'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'max_stock_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!Auth::user()?->isSuperAdmin()) {
            unset($data['unit_rate']);
        }

        $oldValues = $material->toArray();
        $material->update($data);
        $material->load('category');

        AuditService::log(
            action: 'update',
            module: 'materials',
            recordType: Material::class,
            recordId: $material->id,
            oldValues: $oldValues,
            newValues: $material->toArray()
        );

        return response()->json([
            'message' => 'Material updated successfully.',
            'material' => $material,
        ]);
    }

    public function toggleStatus(Material $material): JsonResponse
    {
        $oldStatus = $material->is_active;
        $material->is_active = !$material->is_active;
        $material->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'materials',
            recordType: Material::class,
            recordId: $material->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $material->is_active]
        );

        return response()->json([
            'message' => 'Material status updated successfully.',
            'is_active' => $material->is_active,
        ]);
    }
}

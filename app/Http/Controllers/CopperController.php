<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Dedicated Copper Master screen — copper SWG / diameter definitions.
 * Uses the materials table with category=copper for consistent stock linking.
 */
class CopperController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Material::copper()->with(['lots', 'category'])->orderBy('swg_gauge')->orderBy('name');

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

        $isSuperAdmin = $this->currentUserIsSuperAdmin();
        $materials = $query->paginate(25);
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

        return view('copper.index', compact('materials'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'swg_gauge' => ['required', 'string', 'max:20'],
            'diameter' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'max_stock_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $latestId = Material::max('id') ?? 0;
        $material = Material::create([
            'code' => 'CU-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT),
            'name' => $data['name'],
            'category_id' => MaterialCategory::where('slug', 'copper')->value('id'),
            'unit' => $data['unit'] ?? 'kg',
            'swg_gauge' => $data['swg_gauge'],
            'diameter' => $data['diameter'] ?? null,
            'min_stock_level' => $data['min_stock_level'] ?? 0,
            'max_stock_level' => $data['max_stock_level'] ?? null,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'unit_rate' => $this->currentUserIsSuperAdmin() ? ($data['unit_rate'] ?? 0) : 0,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => Auth::id(),
        ]);

        AuditService::log(
            action: 'create',
            module: 'copper',
            recordType: Material::class,
            recordId: $material->id,
            newValues: $material->toArray()
        );

        return response()->json([
            'message' => 'Copper SWG master created successfully.',
            'material' => $material,
        ], 201);
    }

    public function update(Request $request, Material $material): JsonResponse
    {
        if (!$material->isCopper()) {
            return response()->json(['message' => 'Not a copper master record.'], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'swg_gauge' => ['required', 'string', 'max:20'],
            'diameter' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'max_stock_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $material->toArray();
        $material->update([
            'name' => $data['name'],
            'swg_gauge' => $data['swg_gauge'],
            'diameter' => $data['diameter'] ?? null,
            'unit' => $data['unit'] ?? $material->unit,
            'min_stock_level' => $data['min_stock_level'] ?? $material->min_stock_level,
            'max_stock_level' => $data['max_stock_level'] ?? $material->max_stock_level,
            'reorder_level' => $data['reorder_level'] ?? $material->reorder_level,
            'unit_rate' => $this->currentUserIsSuperAdmin() ? ($data['unit_rate'] ?? $material->unit_rate) : $material->unit_rate,
            'description' => $data['description'] ?? $material->description,
            'is_active' => $request->boolean('is_active', $material->is_active),
        ]);

        AuditService::log(
            action: 'update',
            module: 'copper',
            recordType: Material::class,
            recordId: $material->id,
            oldValues: $oldValues,
            newValues: $material->toArray()
        );

        return response()->json([
            'message' => 'Copper master updated successfully.',
            'material' => $material,
        ]);
    }

    public function toggleStatus(Material $material): JsonResponse
    {
        if (!$material->isCopper()) {
            return response()->json(['message' => 'Not a copper master record.'], 422);
        }

        $oldStatus = $material->is_active;
        $material->is_active = !$material->is_active;
        $material->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'copper',
            recordType: Material::class,
            recordId: $material->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $material->is_active]
        );

        return response()->json([
            'message' => 'Copper status updated.',
            'is_active' => $material->is_active,
        ]);
    }

    private function currentUserIsSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\MaterialCategory;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaterialCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = MaterialCategory::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json($categories);
    }

    public function page(Request $request): View
    {
        $query = MaterialCategory::withCount('materials')->orderBy('name');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $status = $request->input('status', 'active');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $categories = $query->paginate(25)->withQueryString();

        return view('material_categories.index', compact('categories'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:material_categories,name'],
        ]);

        $category = MaterialCategory::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'is_active' => true,
        ]);

        AuditService::log(
            action: 'create',
            module: 'material_categories',
            recordType: MaterialCategory::class,
            recordId: $category->id,
            newValues: $category->toArray()
        );

        return response()->json([
            'message' => 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, MaterialCategory $materialCategory): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('material_categories', 'name')->ignore($materialCategory->id)],
        ]);

        $oldValues = $materialCategory->toArray();
        $materialCategory->update(['name' => $data['name']]);

        AuditService::log(
            action: 'update',
            module: 'material_categories',
            recordType: MaterialCategory::class,
            recordId: $materialCategory->id,
            oldValues: $oldValues,
            newValues: $materialCategory->toArray()
        );

        return response()->json([
            'message' => 'Category updated successfully.',
            'category' => $materialCategory,
        ]);
    }

    public function toggleStatus(MaterialCategory $materialCategory): JsonResponse
    {
        $oldStatus = $materialCategory->is_active;
        $materialCategory->is_active = ! $materialCategory->is_active;
        $materialCategory->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'material_categories',
            recordType: MaterialCategory::class,
            recordId: $materialCategory->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $materialCategory->is_active]
        );

        return response()->json([
            'message' => 'Category status updated successfully.',
            'is_active' => $materialCategory->is_active,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'category';
        }

        $slug = $base;
        $suffix = 2;
        while (MaterialCategory::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}

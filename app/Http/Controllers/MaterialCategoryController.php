<?php

namespace App\Http\Controllers;

use App\Models\MaterialCategory;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaterialCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = MaterialCategory::with('parent:id,name,slug,code,is_active')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', fn ($parent) => $parent->where('is_active', true));
            })
            ->orderBy('name')
            ->get(['id', 'parent_id', 'code', 'name', 'slug']);

        return response()->json($categories);
    }

    public function page(Request $request): View
    {
        $query = MaterialCategory::query()
            ->mains()
            ->with(['children' => function ($children) use ($request) {
                $children->withCount('subcategoryMaterials')->orderBy('name');
                $this->applyStatusFilter($children, $request->input('status', 'active'));
                if ($request->filled('search')) {
                    $search = $request->search;
                    $children->where(function ($childQuery) use ($search) {
                        $childQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhereHas('parent', fn ($parent) => $parent->where('name', 'like', '%'.$search.'%'));
                    });
                }
            }])
            ->withCount([
                'materials',
                'children' => function ($children) use ($request) {
                    $this->applyStatusFilter($children, $request->input('status', 'active'));
                },
            ])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($mainQuery) use ($search) {
                $mainQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhereHas('children', fn ($child) => $child->where('name', 'like', '%'.$search.'%'));
            });
        }

        $this->applyStatusFilter($query, $request->input('status', 'active'));

        $categories = $query->paginate(25)->withQueryString();
        $mainCategories = MaterialCategory::mains()->orderBy('name')->get(['id', 'name', 'code', 'is_active']);

        return view('material_categories.index', compact('categories', 'mainCategories'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $category = MaterialCategory::create([
            'parent_id' => $data['parent_id'] ?? null,
            'code' => $data['code'] ?? null,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'is_active' => true,
        ]);

        $category->load('parent:id,name,slug,code');

        AuditService::log(
            action: 'create',
            module: 'material_categories',
            recordType: MaterialCategory::class,
            recordId: $category->id,
            newValues: $category->toArray()
        );

        return response()->json([
            'message' => $category->parent_id ? 'Subcategory created successfully.' : 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, MaterialCategory $materialCategory): JsonResponse
    {
        $data = $this->validated($request, $materialCategory);

        $oldValues = $materialCategory->toArray();
        $materialCategory->update([
            'parent_id' => $data['parent_id'] ?? null,
            'code' => array_key_exists('code', $data) ? $data['code'] : $materialCategory->code,
            'name' => $data['name'],
        ]);
        $materialCategory->load('parent:id,name,slug,code');

        AuditService::log(
            action: 'update',
            module: 'material_categories',
            recordType: MaterialCategory::class,
            recordId: $materialCategory->id,
            oldValues: $oldValues,
            newValues: $materialCategory->toArray()
        );

        return response()->json([
            'message' => $materialCategory->parent_id ? 'Subcategory updated successfully.' : 'Category updated successfully.',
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

    private function validated(Request $request, ?MaterialCategory $category = null): array
    {
        $parentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('material_categories', 'name')
                    ->where(function ($query) use ($parentId) {
                        if ($parentId) {
                            $query->where('parent_id', $parentId);
                        } else {
                            $query->whereNull('parent_id');
                        }
                    })
                    ->ignore($category?->id),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:material_categories,id'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        $data['parent_id'] = $parentId;
        $data['code'] = isset($data['code']) && $data['code'] !== '' ? strtoupper($data['code']) : null;

        if ($parentId) {
            $parent = MaterialCategory::find($parentId);
            if (! $parent || ! $parent->isMain()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Choose a main category as the parent.',
                ]);
            }

            if ($category && (int) $category->id === $parentId) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent.',
                ]);
            }

            if ($category && $category->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Move or remove subcategories before converting this category into a subcategory.',
                ]);
            }

            $data['code'] = null;
        }

        if ($category && $category->isMain() && $parentId && $category->materials()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'This category is already used on materials, so it must stay a main category.',
            ]);
        }

        return $data;
    }

    private function applyStatusFilter($query, string $status): void
    {
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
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

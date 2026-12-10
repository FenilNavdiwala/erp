<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\Supplier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Supplier::with(['country', 'stateRelation', 'cityRelation'])->orderByDesc('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('contact_person', 'like', "%{$s}%")
                    ->orWhere('gst_number', 'like', "%{$s}%")
                    ->orWhereHas('cityRelation', function ($cq) use ($s) {
                        $cq->where('name', 'like', "%{$s}%");
                    })
                    ->orWhereHas('stateRelation', function ($sq) use ($s) {
                        $sq->where('name', 'like', "%{$s}%");
                    })
                    ->orWhereHas('country', function ($coq) use ($s) {
                        $coq->where('name', 'like', "%{$s}%");
                    });
            });
        }

        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        // if $statusFilter === 'all', no condition applied

        $suppliers = $query->paginate(25);
        $countries = Country::orderBy('name')->get();

        if ($request->wantsJson()) {
            return response()->json($suppliers);
        }

        return view('suppliers.index', compact('suppliers', 'countries'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        // Auto-generate Code: SUPP-0001
        $latestId = Supplier::max('id') ?? 0;
        $data['code'] = 'SUPP-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);
        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $supplier = Supplier::create($data);

        AuditService::log(
            action: 'create',
            module: 'suppliers',
            recordType: Supplier::class,
            recordId: $supplier->id,
            newValues: $supplier->toArray()
        );

        return response()->json([
            'message' => 'Supplier created successfully.',
            'supplier' => $supplier->load('country', 'stateRelation', 'cityRelation'),
        ], 201);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $supplier->toArray();
        $supplier->update($data);

        AuditService::log(
            action: 'update',
            module: 'suppliers',
            recordType: Supplier::class,
            recordId: $supplier->id,
            oldValues: $oldValues,
            newValues: $supplier->toArray()
        );

        return response()->json([
            'message' => 'Supplier updated successfully.',
            'supplier' => $supplier->load('country', 'stateRelation', 'cityRelation'),
        ]);
    }

    public function toggleStatus(Supplier $supplier): JsonResponse
    {
        $oldStatus = $supplier->is_active;
        $supplier->is_active = !$supplier->is_active;
        $supplier->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'suppliers',
            recordType: Supplier::class,
            recordId: $supplier->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $supplier->is_active]
        );

        return response()->json([
            'message' => 'Supplier status updated successfully.',
            'is_active' => $supplier->is_active,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Location::withCount([
            'motors as motors_count' => function ($q) {
                $q->whereNotIn('status', ['DISPATCHED', 'CANCELLED']);
            },
            'materialLots as material_lots_count' => function ($q) {
                $q->where('is_active', true)->where('current_weight', '>', 0);
            },
        ])->orderByDesc('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%");
            });
        }

        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        // if $statusFilter === 'all', no condition applied

        $locations = $query->paginate(25);

        if ($request->wantsJson()) {
            return response()->json($locations);
        }

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $location = Location::create($data);

        AuditService::log(
            action: 'create',
            module: 'locations',
            recordType: Location::class,
            recordId: $location->id,
            newValues: $location->toArray()
        );

        return response()->json([
            'message' => 'Location created successfully.',
            'location' => $location,
        ], 201);
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('locations')->ignore($location->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $location->toArray();
        $location->update($data);

        AuditService::log(
            action: 'update',
            module: 'locations',
            recordType: Location::class,
            recordId: $location->id,
            oldValues: $oldValues,
            newValues: $location->toArray()
        );

        return response()->json([
            'message' => 'Location updated successfully.',
            'location' => $location,
        ]);
    }

    public function toggleStatus(Location $location): JsonResponse
    {
        $oldStatus = $location->is_active;
        $location->is_active = !$location->is_active;
        $location->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'locations',
            recordType: Location::class,
            recordId: $location->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $location->is_active]
        );

        return response()->json([
            'message' => 'Location status updated successfully.',
            'is_active' => $location->is_active,
        ]);
    }
}

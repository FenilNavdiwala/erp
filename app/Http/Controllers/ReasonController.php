<?php

namespace App\Http\Controllers;

use App\Models\Reason;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReasonController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Reason::orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $query->where('description', 'like', "%{$request->search}%");
        }

        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        // if $statusFilter === 'all', no condition applied

        $reasons = $query->paginate(25);

        if ($request->wantsJson()) {
            return response()->json($reasons);
        }

        return view('reasons.index', compact('reasons'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:adjustment,scrap,return,rework,cancellation,correction'],
            'description' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $reason = Reason::create($data);

        AuditService::log(
            action: 'create',
            module: 'reasons',
            recordType: Reason::class,
            recordId: $reason->id,
            newValues: $reason->toArray()
        );

        return response()->json([
            'message' => 'Reason created successfully.',
            'reason' => $reason,
        ], 201);
    }

    public function update(Request $request, Reason $reason): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:adjustment,scrap,return,rework,cancellation,correction'],
            'description' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $reason->toArray();
        $reason->update($data);

        AuditService::log(
            action: 'update',
            module: 'reasons',
            recordType: Reason::class,
            recordId: $reason->id,
            oldValues: $oldValues,
            newValues: $reason->toArray()
        );

        return response()->json([
            'message' => 'Reason updated successfully.',
            'reason' => $reason,
        ]);
    }

    public function toggleStatus(Reason $reason): JsonResponse
    {
        $oldStatus = $reason->is_active;
        $reason->is_active = !$reason->is_active;
        $reason->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'reasons',
            recordType: Reason::class,
            recordId: $reason->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $reason->is_active]
        );

        return response()->json([
            'message' => 'Reason status updated successfully.',
            'is_active' => $reason->is_active,
        ]);
    }
}

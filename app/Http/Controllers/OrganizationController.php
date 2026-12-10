<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Organization::withCount(['users', 'locations', 'motors'])->orderByDesc('id');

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

        $organizations = $query->paginate(25);
        $activeOrganizationId = OrganizationContext::activeId();

        if ($request->wantsJson()) {
            return response()->json($organizations);
        }

        return view('organizations.index', compact('organizations', 'activeOrganizationId'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:organizations,code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $organization = Organization::create($data);

        AuditService::log(
            action: 'create',
            module: 'organizations',
            recordType: Organization::class,
            recordId: $organization->id,
            newValues: $organization->toArray()
        );

        return response()->json([
            'message' => 'Organization created successfully.',
            'organization' => $organization,
        ], 201);
    }

    public function update(Request $request, Organization $organization): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('organizations')->ignore($organization->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $oldValues = $organization->toArray();
        $organization->update($data);

        AuditService::log(
            action: 'update',
            module: 'organizations',
            recordType: Organization::class,
            recordId: $organization->id,
            oldValues: $oldValues,
            newValues: $organization->toArray()
        );

        return response()->json([
            'message' => 'Organization updated successfully.',
            'organization' => $organization,
        ]);
    }

    public function toggleStatus(Organization $organization): JsonResponse
    {
        $oldStatus = $organization->is_active;
        $organization->is_active = !$organization->is_active;
        $organization->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'organizations',
            recordType: Organization::class,
            recordId: $organization->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $organization->is_active]
        );

        return response()->json([
            'message' => 'Organization status updated successfully.',
            'is_active' => $organization->is_active,
        ]);
    }

    public function switchActive(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can switch organizations.');
        }

        $orgId = $request->input('organization_id');
        if ($orgId === null || $orgId === '' || $orgId === 'all') {
            OrganizationContext::setActiveId(null);
            $label = 'All Organizations';
        } else {
            $org = Organization::where('is_active', true)->findOrFail((int) $orgId);
            OrganizationContext::setActiveId($org->id);
            $label = $org->name;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Switched active organization to {$label}.",
                'active_organization_id' => OrganizationContext::activeId(),
            ]);
        }

        return redirect()->back()->with('success', "Switched active organization to {$label}.");
    }
}

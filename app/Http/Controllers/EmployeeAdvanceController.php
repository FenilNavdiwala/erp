<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAdvance;
use App\Models\User;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmployeeAdvanceController extends Controller
{
    public function index(Request $request): View
    {
        $query = EmployeeAdvance::with('user')->orderByDesc('advance_date')->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $advances = $query->paginate(25);
        $orgId = OrganizationContext::activeId();
        $employees = User::where('is_active', true)
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereDoesntHave('role', fn ($q) => $q->where('name', 'superadmin'))
            ->orderBy('name')
            ->get();

        return view('payroll.advances', compact('advances', 'employees'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'advance_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'monthly_deduction' => ['required', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'in:cash,bank_transfer,upi,cheque'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['recovered_amount'] = 0;
        $data['status'] = 'active';
        $data['created_by'] = Auth::id();

        $advance = EmployeeAdvance::create($data);

        AuditService::log(
            action: 'create',
            module: 'payroll',
            recordType: EmployeeAdvance::class,
            recordId: $advance->id,
            newValues: $advance->toArray()
        );

        return response()->json([
            'message' => 'Salary advance recorded successfully.',
            'advance' => $advance->load('user'),
        ], 201);
    }

    public function cancel(EmployeeAdvance $advance): JsonResponse
    {
        if ($advance->status !== 'active') {
            return response()->json(['message' => 'Only active advances can be cancelled.'], 422);
        }

        $old = ['status' => $advance->status];
        $advance->update(['status' => 'cancelled']);

        AuditService::log(
            action: 'update',
            module: 'payroll',
            recordType: EmployeeAdvance::class,
            recordId: $advance->id,
            oldValues: $old,
            newValues: ['status' => 'cancelled']
        );

        return response()->json(['message' => 'Advance cancelled.']);
    }
}

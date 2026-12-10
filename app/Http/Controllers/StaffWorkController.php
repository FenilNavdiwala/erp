<?php

namespace App\Http\Controllers;

use App\Models\JobCard;
use App\Models\StaffWorkAssignment;
use App\Models\StaffWorkUpdate;
use App\Models\User;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffWorkController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $canAssign = $user->hasPermission('work_assignments.add');

        $query = StaffWorkAssignment::with(['user', 'assigner', 'jobCard', 'latestUpdate'])
            ->withCount('updates')
            ->orderByDesc('assigned_date')
            ->orderByDesc('id');

        if (!$canAssign) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('work_type') && $request->work_type !== 'all') {
            $query->where('work_type', $request->work_type);
        }

        if ($request->filled('date')) {
            $query->whereDate('assigned_date', $request->date);
        }

        $assignments = $query->paginate(25);

        $orgId = OrganizationContext::activeId();
        $staff = User::where('is_active', true)
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereDoesntHave('role', fn ($q) => $q->where('name', 'superadmin'))
            ->orderBy('name')
            ->get();

        $jobCards = JobCard::orderByDesc('id')->limit(100)->get(['id', 'job_id']);

        $statsQuery = StaffWorkAssignment::query()
            ->when(!$canAssign, fn ($q) => $q->where('user_id', $user->id));

        $stats = [
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'in_progress' => (clone $statsQuery)->where('status', 'in_progress')->count(),
            'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
            'updates_today' => StaffWorkUpdate::whereDate('update_date', date('Y-m-d'))
                ->when(!$canAssign, fn ($q) => $q->where('user_id', $user->id))
                ->count(),
        ];

        return view('work_assignments.index', compact('assignments', 'staff', 'jobCards', 'stats', 'canAssign'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'job_card_id' => ['nullable', 'exists:job_cards,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'work_type' => ['required', 'in:regular,daily,job_card,maintenance'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assigned_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);

        $data['assigned_by'] = Auth::id();
        $data['status'] = 'pending';

        $assignment = StaffWorkAssignment::create($data);

        AuditService::log(
            action: 'create',
            module: 'work_assignments',
            recordType: StaffWorkAssignment::class,
            recordId: $assignment->id,
            newValues: $assignment->toArray()
        );

        return response()->json([
            'message' => 'Work assigned successfully.',
            'assignment' => $assignment->load(['user', 'jobCard']),
        ], 201);
    }

    public function addUpdate(Request $request, StaffWorkAssignment $assignment): JsonResponse
    {
        $user = Auth::user();
        if (!$user->hasPermission('work_assignments.add') && (int) $assignment->user_id !== (int) $user->id) {
            return response()->json(['message' => 'You can only post updates on your own assigned work.'], 403);
        }

        $data = $request->validate([
            'update_date' => ['required', 'date'],
            'status' => ['required', 'in:pending,in_progress,completed,on_hold'],
            'hours_worked' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'progress_note' => ['required', 'string', 'max:2000'],
        ]);

        $update = DB::transaction(function () use ($assignment, $data, $user) {
            $update = StaffWorkUpdate::create([
                'staff_work_assignment_id' => $assignment->id,
                'user_id' => $user->id,
                'update_date' => $data['update_date'],
                'status' => $data['status'],
                'hours_worked' => (float) ($data['hours_worked'] ?? 0),
                'progress_note' => $data['progress_note'],
            ]);

            $assignment->update(['status' => $data['status']]);
            return $update;
        });

        AuditService::log(
            action: 'update',
            module: 'work_assignments',
            recordType: StaffWorkAssignment::class,
            recordId: $assignment->id,
            newValues: $update->toArray()
        );

        return response()->json([
            'message' => 'Daily work update saved.',
            'update' => $update->load('user'),
        ], 201);
    }

    public function history(StaffWorkAssignment $assignment): JsonResponse
    {
        $assignment->load(['user', 'assigner', 'jobCard', 'updates.user']);
        return response()->json($assignment);
    }

    public function destroy(StaffWorkAssignment $assignment): JsonResponse
    {
        $assignment->delete();

        AuditService::log(
            action: 'delete',
            module: 'work_assignments',
            recordType: StaffWorkAssignment::class,
            recordId: $assignment->id
        );

        return response()->json(['message' => 'Work assignment deleted.']);
    }
}

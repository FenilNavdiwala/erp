<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->input('date', date('Y-m-d'));
        $employees = $this->activeStaff();

        $existing = Attendance::whereDate('attendance_date', $date)
            ->get()
            ->keyBy('user_id');

        return view('attendance.index', compact('date', 'employees', 'existing'));
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.user_id' => ['required', 'exists:users,id'],
            'records.*.status' => ['required', 'in:present,half_day,absent,leave,holiday'],
            'records.*.overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $date = $data['attendance_date'];
        $userId = Auth::id();

        foreach ($data['records'] as $rec) {
            Attendance::updateOrCreate(
                [
                    'user_id' => $rec['user_id'],
                    'attendance_date' => $date,
                ],
                [
                    'status' => $rec['status'],
                    'overtime_hours' => (float) ($rec['overtime_hours'] ?? 0),
                    'remarks' => $rec['remarks'] ?? null,
                    'marked_by' => $userId,
                ]
            );
        }

        AuditService::log(
            action: 'update',
            module: 'attendance',
            recordType: Attendance::class,
            recordId: null,
            newValues: ['attendance_date' => $date, 'count' => count($data['records'])]
        );

        return redirect()
            ->route('attendance.index', ['date' => $date])
            ->with('success', 'Attendance saved for ' . Carbon::parse($date)->format('d M Y') . '.');
    }

    public function summary(Request $request): View
    {
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employees = $this->activeStaff();
        $attendances = Attendance::whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('user_id');

        $rows = $employees->map(function (User $emp) use ($attendances) {
            $empAtt = $attendances->get($emp->id, collect());
            $present = $empAtt->where('status', 'present')->count();
            $halfDay = $empAtt->where('status', 'half_day')->count();
            $leave = $empAtt->where('status', 'leave')->count();
            $holiday = $empAtt->where('status', 'holiday')->count();
            $absent = $empAtt->where('status', 'absent')->count();
            $payableDays = $present + ($halfDay * 0.5) + $leave + $holiday;
            $otHours = (float) $empAtt->sum('overtime_hours');

            return [
                'employee' => $emp,
                'present' => $present,
                'half_day' => $halfDay,
                'leave' => $leave,
                'holiday' => $holiday,
                'absent' => $absent,
                'payable_days' => $payableDays,
                'overtime_hours' => $otHours,
            ];
        });

        return view('attendance.summary', compact('month', 'year', 'rows'));
    }

    protected function activeStaff()
    {
        $orgId = OrganizationContext::activeId();
        return User::where('is_active', true)
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereDoesntHave('role', fn ($q) => $q->where('name', 'superadmin'))
            ->orderBy('name')
            ->get();
    }
}

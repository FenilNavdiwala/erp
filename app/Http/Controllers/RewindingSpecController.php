<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobCard;
use App\Services\MotorChecklistConfig;
use App\Services\RewindingAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RewindingSpecController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if (!$request->user()?->canAccessRewindingSpecs()) {
            abort(403, 'You do not have permission to access Rewinding Specifications.');
        }

        if ($request->boolean('lock')) {
            RewindingAccessService::lockModule($request);
        }

        $isUnlocked = RewindingAccessService::isModuleUnlocked($request);
        $canChangePassword = RewindingAccessService::canChangePassword($request->user());
        $motorTypes = MotorChecklistConfig::motorTypes();

        if (!$isUnlocked) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Password verification required to access Rewinding Specifications.',
                    'locked' => true,
                ], 403);
            }

            return view('rewinding_specs.index', [
                'isUnlocked' => false,
                'canChangePassword' => $canChangePassword,
                'motorTypes' => $motorTypes,
                'customers' => collect(),
                'jobCards' => collect(),
            ]);
        }

        $jobCards = $this->filteredQuery($request)
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'vendor_code']);

        if ($request->wantsJson()) {
            return response()->json([
                'locked' => false,
                'job_cards' => $jobCards,
                'motor_types' => $motorTypes,
                'can_change_password' => $canChangePassword,
            ]);
        }

        return view('rewinding_specs.index', [
            'isUnlocked' => true,
            'canChangePassword' => $canChangePassword,
            'motorTypes' => $motorTypes,
            'customers' => $customers,
            'jobCards' => $jobCards,
        ]);
    }

    public function verifyPassword(Request $request): JsonResponse
    {
        if (!$request->user()?->canAccessRewindingSpecs()) {
            return response()->json([
                'message' => 'You do not have permission to access Rewinding Specifications.',
            ], 403);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!RewindingAccessService::verifyPassword((string) $request->input('password'))) {
            return response()->json([
                'message' => 'Incorrect password for Rewinding Specifications.',
            ], 422);
        }

        $token = RewindingAccessService::unlockModule($request);

        return response()->json([
            'unlocked' => true,
            'rewinding_token' => $token,
            'message' => 'Rewinding Specifications unlocked.',
        ]);
    }

    public function lock(Request $request): JsonResponse|RedirectResponse
    {
        if (!$request->user()?->canAccessRewindingSpecs()) {
            abort(403);
        }

        RewindingAccessService::lockModule($request);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Rewinding Specifications locked.']);
        }

        return redirect()->route('rewinding-specs.index')
            ->with('success', 'Rewinding Specifications locked.');
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $this->authorizeUnlocked($request);

        $rows = $this->filteredQuery($request)->orderByDesc('id')->get();
        $motorTypes = MotorChecklistConfig::motorTypes();
        $filename = 'rewinding_specifications_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows, $motorTypes) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens special characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Job Card No',
                'Created Date',
                'Motor ID',
                'Motor Serial No',
                'Customer Name',
                'Vendor Code',
                'Motor Type',
                'Make',
                'HP',
                'kW',
                'RPM',
                'Rewinding Required',
                'Job Status',
                'Winding Data & Specs',
                'Old Scrap Weight',
                'Total Coil Wt',
                'One Coil Wt',
                'Came Connection',
                'Rewind Connection',
                'Came Slot Pitch',
                'Rewind Slot Pitch',
                'Came Turns',
                'Rewind Turns',
                'Came Gauge Size',
                'Rewind Gauge Size',
                'Came Winding',
                'Rewind Winding',
                'Came Jumper',
                'Rewind Jumper',
                'Came Coil Set',
                'Rewind Coil Set',
                'Stator Length',
                'Stator Dia',
                'Rotor Length',
                'Rotor Dia',
                'Farma',
                'Slot Size',
                'DE Bearing',
                'NDE Bearing',
                'Amp R (Star / Delta)',
                'Amp Y (Star / Delta)',
                'Amp B (Star / Delta)',
                'Notes',
            ]);

            foreach ($rows as $jc) {
                $m = $jc->motor;
                $rd = is_array($jc->rewinding_data) ? $jc->rewinding_data : [];
                $reqLabel = $jc->rewinding_required === null ? 'Not Set' : ($jc->rewinding_required ? 'Yes' : 'No');

                fputcsv($handle, [
                    $jc->job_id,
                    $jc->created_at?->format('d/m/Y'),
                    $m?->motor_id,
                    $rd['sr_no'] ?? $m?->motor_serial_no,
                    $rd['company_name'] ?? $m?->customer?->name,
                    $m?->vendor_code ?: $m?->customer?->vendor_code,
                    $jc->motor_type ? ($motorTypes[$jc->motor_type] ?? $jc->motor_type) : ($rd['type'] ?? ''),
                    $rd['make'] ?? $m?->make,
                    $m?->rating_hp,
                    $m?->rating_kw,
                    $rd['rpm'] ?? $m?->rpm,
                    $reqLabel,
                    strtoupper(str_replace('_', ' ', $jc->status)),
                    $jc->winding_details,
                    $rd['came_old_scrap_weight'] ?? '',
                    $rd['rewind_total_coil_wt'] ?? '',
                    $rd['rewind_one_coil_wt'] ?? '',
                    $rd['came_connection'] ?? '',
                    $rd['rewind_connection'] ?? '',
                    $rd['came_slot_pitch'] ?? '',
                    $rd['rewind_slot_pitch'] ?? '',
                    $rd['came_turns'] ?? '',
                    $rd['rewind_turns'] ?? '',
                    $rd['came_gauge_size'] ?? '',
                    $rd['rewind_gauge_size'] ?? '',
                    $rd['came_winding'] ?? '',
                    $rd['rewind_winding'] ?? '',
                    $rd['came_jumper'] ?? '',
                    $rd['rewind_jumper'] ?? '',
                    $rd['came_no_of_coil_set'] ?? '',
                    $rd['rewind_no_of_coil_set'] ?? '',
                    $rd['stator_length'] ?? '',
                    $rd['stator_dia'] ?? '',
                    $rd['rotor_length'] ?? '',
                    $rd['rotor_dia'] ?? '',
                    $rd['farma'] ?? '',
                    $rd['slot_size'] ?? '',
                    $rd['de_bearing'] ?? $m?->bearing_number,
                    $rd['nde_bearing'] ?? $m?->bearing_number_nde,
                    trim(($rd['amp_r_star'] ?? '') . ' / ' . ($rd['amp_r_delta'] ?? ''), ' /'),
                    trim(($rd['amp_y_star'] ?? '') . ' / ' . ($rd['amp_y_delta'] ?? ''), ' /'),
                    trim(($rd['amp_b_star'] ?? '') . ' / ' . ($rd['amp_b_delta'] ?? ''), ' /'),
                    $rd['notes'] ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): View
    {
        $this->authorizeUnlocked($request);

        $jobCards = $this->filteredQuery($request)->orderByDesc('id')->get();
        $motorTypes = MotorChecklistConfig::motorTypes();

        return view('rewinding_specs.pdf', compact('jobCards', 'motorTypes'));
    }

    private function authorizeUnlocked(Request $request): void
    {
        if (!$request->user()?->canAccessRewindingSpecs()) {
            abort(403, 'You do not have permission to access Rewinding Specifications.');
        }

        if (!RewindingAccessService::isModuleUnlocked($request)) {
            abort(403, 'Password verification required to access Rewinding Specifications.');
        }
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = JobCard::with(['motor.customer', 'motor.jobType']);

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function (Builder $q) use ($s) {
                $q->where('job_id', 'like', "%{$s}%")
                    ->orWhere('winding_details', 'like', "%{$s}%")
                    ->orWhere('rewinding_data', 'like', "%{$s}%")
                    ->orWhereHas('motor', function (Builder $mq) use ($s) {
                        $mq->where('motor_id', 'like', "%{$s}%")
                            ->orWhere('motor_serial_no', 'like', "%{$s}%")
                            ->orWhere('make', 'like', "%{$s}%")
                            ->orWhere('vendor_code', 'like', "%{$s}%")
                            ->orWhereHas('customer', function (Builder $cq) use ($s) {
                                $cq->where('name', 'like', "%{$s}%")
                                    ->orWhere('vendor_code', 'like', "%{$s}%");
                            });
                    });
            });
        }

        if ($request->filled('job_id')) {
            $jobId = trim((string) $request->input('job_id'));
            $query->where('job_id', 'like', "%{$jobId}%");
        }

        if ($request->filled('motor_type')) {
            $motorType = trim((string) $request->input('motor_type'));
            $motorTypeLabel = MotorChecklistConfig::motorTypes()[$motorType] ?? null;
            $jobTypeAliases = match ($motorType) {
                'squirrel_cage' => ['squirrel_cage', 'sq_induction_motor', 'sq'],
                default => [$motorType],
            };

            $query->where(function (Builder $q) use ($motorType, $motorTypeLabel, $jobTypeAliases) {
                $q->where('motor_type', $motorType)
                    ->orWhere(function (Builder $fallback) use ($motorType, $motorTypeLabel, $jobTypeAliases) {
                        $fallback->whereNull('motor_type')
                            ->where(function (Builder $inner) use ($motorType, $motorTypeLabel, $jobTypeAliases) {
                                $inner->where('rewinding_data', 'like', '%"type":"' . $motorType . '"%')
                                    ->orWhereHas('motor', fn (Builder $mq) => $mq->whereIn('job_type', $jobTypeAliases));
                                if ($motorTypeLabel) {
                                    $inner->orWhere('rewinding_data', 'like', '%"type":"' . $motorTypeLabel . '"%');
                                }
                            });
                    });
            });
        }

        if ($request->filled('motor_serial_no')) {
            $sn = trim((string) $request->input('motor_serial_no'));
            $query->where(function (Builder $q) use ($sn) {
                $q->where('rewinding_data', 'like', "%{$sn}%")
                    ->orWhereHas('motor', fn (Builder $mq) => $mq->where('motor_serial_no', 'like', "%{$sn}%"));
            });
        }

        if ($request->filled('customer_id')) {
            $customerId = $request->input('customer_id');
            $query->whereHas('motor', fn (Builder $mq) => $mq->where('customer_id', $customerId));
        }

        if ($request->filled('customer_name')) {
            $custName = trim((string) $request->input('customer_name'));
            $query->whereHas('motor.customer', fn (Builder $cq) => $cq->where('name', 'like', "%{$custName}%"));
        }

        if ($request->filled('vendor_code')) {
            $vc = trim((string) $request->input('vendor_code'));
            $query->whereHas('motor', function (Builder $mq) use ($vc) {
                $mq->where('vendor_code', 'like', "%{$vc}%")
                    ->orWhereHas('customer', fn (Builder $cq) => $cq->where('vendor_code', 'like', "%{$vc}%"));
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('rewinding_status')) {
            $rs = $request->input('rewinding_status');
            if ($rs === 'yes') {
                $query->where('rewinding_required', true);
            } elseif ($rs === 'no') {
                $query->where('rewinding_required', false);
            } elseif ($rs === 'unset') {
                $query->whereNull('rewinding_required');
            }
        }

        if ($request->filled('job_status')) {
            $query->where('status', $request->input('job_status'));
        }

        if ($request->filled('gauge_size')) {
            $gs = trim((string) $request->input('gauge_size'));
            $query->where(function (Builder $q) use ($gs) {
                $q->where('rewinding_data', 'like', "%{$gs}%")
                    ->orWhere('winding_details', 'like', "%{$gs}%");
            });
        }

        if ($request->filled('connection')) {
            $conn = trim((string) $request->input('connection'));
            $query->where(function (Builder $q) use ($conn) {
                $q->where('rewinding_data', 'like', "%{$conn}%")
                    ->orWhere('winding_details', 'like', "%{$conn}%");
            });
        }

        if ($request->filled('kw_hp')) {
            $kwHp = trim((string) $request->input('kw_hp'));
            $query->where(function (Builder $q) use ($kwHp) {
                $q->where('rewinding_data', 'like', "%{$kwHp}%")
                    ->orWhereHas('motor', function (Builder $mq) use ($kwHp) {
                        $mq->where('rating_kw', 'like', "%{$kwHp}%")
                            ->orWhere('rating_hp', 'like', "%{$kwHp}%");
                    });
            });
        }

        if ($request->filled('rpm')) {
            $rpm = trim((string) $request->input('rpm'));
            $query->where(function (Builder $q) use ($rpm) {
                $q->where('rewinding_data', 'like', "%{$rpm}%")
                    ->orWhereHas('motor', fn (Builder $mq) => $mq->where('rpm', 'like', "%{$rpm}%"));
            });
        }

        if ($request->filled('make')) {
            $make = trim((string) $request->input('make'));
            $query->where(function (Builder $q) use ($make) {
                $q->where('rewinding_data', 'like', "%{$make}%")
                    ->orWhereHas('motor', fn (Builder $mq) => $mq->where('make', 'like', "%{$make}%"));
            });
        }

        if ($request->filled('frame')) {
            $frame = trim((string) $request->input('frame'));
            $query->where(function (Builder $q) use ($frame) {
                $q->where('rewinding_data', 'like', "%{$frame}%")
                    ->orWhereHas('motor', fn (Builder $mq) => $mq->where('frame_size', 'like', "%{$frame}%"));
            });
        }

        return $query;
    }
}

<?php

namespace App\Services;

use App\Models\JobCard;
use App\Models\Process;
use App\Models\ProcessActivity;
use App\Models\Quotation;
use Illuminate\Support\Facades\Auth;

class RepairWorkDetailsConfig
{
    public static function jobScopeOptions(): array
    {
        return [
            'overhauling' => 'Overhauling',
            'rewinding' => 'Rewinding',
            'both' => 'Both',
            'major_repair' => 'Major Repair',
            'others' => 'Others',
        ];
    }

    public static function visualInspectionItems(): array
    {
        return [
            'motor_body' => ['label' => 'Motor Body', 'options' => ['OK', 'Damage', 'Crack', 'NA']],
            'mounting_feet_flange' => ['label' => 'Mounting / Feet / Flange', 'options' => ['OK', 'Damage', 'Crack', 'NA']],
            'shaft_rotation_manual' => ['label' => 'Shaft Rotation (Manual)', 'options' => ['OK', 'Jam', 'Tight', 'Noise', 'NA']],
            'terminal_box' => ['label' => 'Terminal Box', 'options' => ['OK', 'Damage', 'Missing', 'NA']],
            'connection_plate_terminals' => ['label' => 'Connection Plate / Terminals', 'options' => ['OK', 'Damage', 'Burnt', 'NA']],
            'cooling_fan' => ['label' => 'Cooling Fan', 'options' => ['OK', 'Damage', 'Missing', 'NA']],
            'fan_cover' => ['label' => 'Fan Cover', 'options' => ['OK', 'Damage', 'Missing', 'NA']],
            'lead_wire' => ['label' => 'Lead Wire', 'options' => ['OK', 'Damage', 'Brittle', 'NA']],
            'paint_colour' => ['label' => 'Paint / Colour', 'options' => ['OK', 'Damage', 'Rusted', 'NA']],
            'bolts_studs' => ['label' => 'Bolts / Studs', 'options' => ['OK', 'Damage', 'Missing', 'NA']],
        ];
    }

    public static function dismantlingMechanicalItems(): array
    {
        return [
            'stator_winding' => ['label' => 'Stator Winding', 'options' => ['OK', 'Blast', 'Burnt', 'Damage', 'Needs Overhauling', 'NA']],
            'rotor_lamination' => ['label' => 'Rotor Lamination', 'options' => ['OK', 'Damage', 'Rubbed', 'NA']],
            'stator_slots' => ['label' => 'Stator Slots', 'options' => ['OK', 'Damage', 'Burnt', 'NA']],
            'de_side_bearing' => ['label' => 'DE Side Bearing', 'options' => ['OK', 'Damage', 'Jam', 'Noise', 'NA']],
            'nde_side_bearing' => ['label' => 'NDE Side Bearing', 'options' => ['OK', 'Damage', 'Jam', 'Noise', 'NA']],
            'bearing_plate_de' => ['label' => 'Bearing Plate DE', 'options' => ['OK', 'Damage', 'Crack', 'NA']],
            'bearing_plate_nde' => ['label' => 'Bearing Plate NDE', 'options' => ['OK', 'Damage', 'Crack', 'NA']],
            'de_shaft_bearing_seat' => ['label' => 'DE Shaft Bearing Seat', 'options' => ['OK', 'Damage', 'Worn', 'NA']],
            'nde_shaft_bearing_seat' => ['label' => 'NDE Shaft Bearing Seat', 'options' => ['OK', 'Damage', 'Worn', 'NA']],
            'de_endshield_housing' => ['label' => 'DE Endshield Housing', 'options' => ['OK', 'Damage', 'Crack', 'Worn', 'NA']],
            'nde_endshield_housing' => ['label' => 'NDE Endshield Housing', 'options' => ['OK', 'Damage', 'Crack', 'Worn', 'NA']],
            'key_way_and_key' => ['label' => 'Key Way and Key', 'options' => ['OK', 'Damage', 'Worn', 'NA']],
            'coupling_seat_shaft' => ['label' => 'Coupling Seat Shaft', 'options' => ['OK', 'Damage', 'Worn', 'NA']],
            'shaft_surface' => ['label' => 'Shaft Surface', 'options' => ['OK', 'Damage', 'Scored', 'NA']],
            'rotor_condition' => ['label' => 'Rotor Condition', 'options' => ['OK', 'Damage', 'Bent', 'NA']],
            'lamination_core_condition' => ['label' => 'Lamination / Core Condition', 'options' => ['OK', 'Damage', 'Hot Spot', 'NA']],
        ];
    }

    public static function mechanicalMeasurementParams(): array
    {
        return [
            'bearing_housing_bore' => 'Bearing Housing Bore (mm)',
            'endshield_housing_bore' => 'Endshield Housing Bore (mm)',
            'shaft_dia_bearing_seat' => 'Shaft Dia – Bearing Seat (mm)',
            'shaft_dia_coupling_seat' => 'Shaft Dia – Coupling Seat (mm)',
            'shaft_runout_tir' => 'Shaft Run-out (TIR) (mm)',
            'rotor_runout_tir' => 'Rotor Run-out (TIR) (mm)',
            'air_gap' => 'Air Gap (mm)',
            'bearing_fit_clearance' => 'Bearing Fit / Clearance (mm)',
            'housing_face_runout' => 'Housing / Endshield Face Run-out (mm)',
            'flange_face_flatness' => 'Flange / Mounting Face Flatness (mm)',
        ];
    }

    public static function shaftRepairScopeOptions(): array
    {
        return [
            'shaft_machining' => 'Shaft Machining & Restoration',
            'keyway_repair' => 'Keyway Repair & Machining',
            'bearing_seat_restoration' => 'Bearing Seat Restoration',
            'housing_endshield_repair' => 'Housing / Endshield Repair (Bush/Sleeve)',
            'thread_repair' => 'Thread Repair & Retaping',
            'flange_mounting_repair' => 'Flange & Mounting-Face Repair',
            'coupling_seat_repair' => 'Coupling Seat Repair',
            'welding_fabrication' => 'Welding / Fabrication (Surface Restoration)',
            'lathe_machining' => 'Lathe Machining of Components',
            'rotor_shaft_runout_correction' => 'Rotor Shaft Run-out Correction',
        ];
    }

    public static function recommendedActions(): array
    {
        return ['Repair', 'Rewind', 'Overhaul', 'Reject'];
    }

    public static function overallDispositions(): array
    {
        return [
            'Repairable',
            'Under Observation',
            'Reject – Non Repairable',
        ];
    }

    public static function quotationCategories(): array
    {
        return [
            'Rewinding' => 'Rewinding',
            'Replacement' => 'Replacement',
            'Machining' => 'Machining',
            'Service' => 'Service',
        ];
    }

    /**
     * Automatically synchronize ProcessActivity rows on a JobCard based on its
     * Motor Status, Repair & Work Details, Rewinding Specs, Testing Records, and Final Inspection.
     * Stages with is_manual_override = true are NEVER overwritten.
     */
    public static function syncProcessActivities(JobCard $jobCard): array
    {
        $jobCard->loadMissing(['motor', 'testRecords']);
        $processes = Process::withoutGlobalScope('organization')
            ->where('is_active', true)
            ->orderBy('sequence_order')
            ->get();
        if ($processes->isEmpty()) {
            return ['created' => 0, 'updated' => 0];
        }

        $report = is_array($jobCard->repair_report_data) ? $jobCard->repair_report_data : [];
        $motorStatus = strtoupper((string) ($jobCard->motor?->status ?? ''));
        $jobScopes = array_map('strtolower', (array) ($report['motor_details']['job_scope'] ?? []));
        $recommendedAction = strtolower((string) ($report['approval']['recommended_action'] ?? ''));
        $disposition = strtolower((string) ($report['approval']['overall_disposition'] ?? ''));
        $isRejected = str_contains($disposition, 'reject')
            || $recommendedAction === 'reject'
            || $motorStatus === 'CANCELLED'
            || $jobCard->status === 'cancelled';

        $rewindingExcludedByFir = $isRejected
            || $jobCard->rewinding_required === false
            || ($jobScopes !== [] && count(array_intersect($jobScopes, ['rewinding', 'both', 'overhauling'])) === 0);

        $shaftScope = (array) ($report['shaft_repair_scope']['items'] ?? []);
        $shaftOther = trim((string) ($report['shaft_repair_scope']['others_text'] ?? ''));
        $hasCustomShaft = collect($report['shaft_repair_scope']['custom'] ?? [])
            ->contains(fn ($r) => !empty($r['checked']) && trim((string) ($r['label'] ?? '')) !== '');
        $needsMechanical = !$isRejected && (
            $jobCard->mechanical_repair_required === true
            || count($shaftScope) > 0
            || $hasCustomShaft
            || $shaftOther !== ''
            || in_array('major_repair', $jobScopes, true)
            || in_array('both', $jobScopes, true)
            || $recommendedAction === 'repair'
            || in_array($motorStatus, ['MECHANICAL_REPAIR', 'MACHINING'], true)
        );

        $balancingReq = strtolower((string) ($report['rotor_balancing']['balancing_required'] ?? ''));
        $balancingResult = strtolower((string) ($report['rotor_balancing']['balancing_result'] ?? ''));

        $visualDone = !empty($report['approval']['inspected_by'])
            || $jobCard->initial_inspection_done === true
            || collect($report['visual_inspection'] ?? [])->contains(fn ($r) => !empty($r['condition']))
            || collect($report['visual_inspection']['custom'] ?? [])->contains(fn ($r) => !empty($r['condition']) || trim((string) ($r['label'] ?? '')) !== '')
            || in_array($motorStatus, ['DISMANTLING', 'REWINDING', 'MECHANICAL_REPAIR', 'MACHINING', 'BALANCING', 'VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true);

        $dismantlingMechanicalDone = collect($report['dismantling_mechanical'] ?? [])->contains(fn ($r) => !empty($r['condition']))
            || collect($report['dismantling_mechanical']['custom'] ?? [])->contains(fn ($r) => !empty($r['condition']) || trim((string) ($r['label'] ?? '')) !== '');
        $dismantlingDone = $jobCard->dismantling_date !== null
            || $dismantlingMechanicalDone
            || in_array($motorStatus, ['REWINDING', 'MECHANICAL_REPAIR', 'MACHINING', 'BALANCING', 'VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true);

        $hasElectricalMeasurement = collect(array_merge(
            \Illuminate\Support\Arr::flatten((array) ($report['electrical_tests'] ?? [])),
            \Illuminate\Support\Arr::flatten((array) ($report['core_test'] ?? []))
        ))->contains(fn ($v) => trim((string) $v) !== '' && trim((string) $v) !== '0');

        $hasMechanicalMeasurement = collect($report['mechanical_measurements'] ?? [])->contains(
            fn ($r) => trim((string) ($r['de'] ?? '')) !== ''
                || trim((string) ($r['nde'] ?? '')) !== ''
                || trim((string) ($r['limit'] ?? '')) !== ''
        ) || collect($report['mechanical_measurements']['custom'] ?? [])->contains(
            fn ($r) => trim((string) ($r['de'] ?? '')) !== ''
                || trim((string) ($r['nde'] ?? '')) !== ''
                || trim((string) ($r['limit'] ?? '')) !== ''
        );

        $hasFirReport = !empty($report['approval']['inspected_by'])
            || !empty($report['approval']['recommended_action'])
            || !empty($report['approval']['overall_disposition'])
            || ($visualDone && $dismantlingDone);

        $jobQuotation = Quotation::withoutGlobalScope('organization')->where('job_card_id', $jobCard->id)->first();

        $rewindingData = is_array($jobCard->rewinding_data) ? $jobCard->rewinding_data : [];
        $hasRewindingSpecs = filled($jobCard->winding_details)
            || collect($rewindingData)->except(['company_name', 'job_no', 'make', 'sr_no', 'kw_hp', 'frame', 'rpm', 'type'])->filter()->isNotEmpty();
        $hasCoilData = filled($rewindingData['rewind_turns'] ?? null)
            || filled($rewindingData['rewind_gauge_size'] ?? null)
            || filled($rewindingData['rewind_total_coil_wt'] ?? null);
        $hasConnData = filled($rewindingData['rewind_connection'] ?? null)
            || filled($rewindingData['rewind_jumper'] ?? null);

        $hasPassedTest = $jobCard->testRecords->contains(fn ($t) => strtolower((string) $t->overall_result) === 'pass');
        $isFinished = $jobCard->status === 'completed'
            || $jobCard->final_inspection_date !== null
            || in_array($motorStatus, ['FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true);

        $rewindingStages = [
            'Pre Rewinding Process',
            'Coil Winding & Insertion',
            'Connection & Lacing',
            'Pre-varnish Testing (Surge/Resistance)',
            'VPI / Varnishing & Baking',
        ];

        $existing = ProcessActivity::withoutGlobalScope('organization')
            ->where('job_card_id', $jobCard->id)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (ProcessActivity $activity) => (int) ($activity->organization_id === $jobCard->organization_id))
            ->keyBy('process_id');
        $userId = Auth::id() ?? $jobCard->created_by;
        $now = now();
        $created = 0;
        $updated = 0;

        foreach ($processes as $process) {
            $name = $process->name;
            $act = $existing->get($process->id);
            if ($act?->is_manual_override) {
                continue;
            }

            $desiredStatus = 'pending';
            $remarks = null;

            if ($name === 'Visual Inspection') {
                if ($visualDone) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Visual Inspection / Motor stage';
                } elseif ($motorStatus === 'INSPECTION') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started from Motor Stage: INSPECTION';
                }
            } elseif ($name === 'Electrical Measurement') {
                if ($isRejected && !$hasElectricalMeasurement) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($hasElectricalMeasurement || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Incoming Electrical Tests';
                } elseif ($visualDone || $motorStatus === 'INSPECTION') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started from Inspection';
                }
            } elseif ($name === 'Dismantling') {
                if ($isRejected && !$dismantlingDone) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected / cancelled';
                } elseif ($dismantlingDone) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Inspection After Dismantling';
                } elseif ($motorStatus === 'DISMANTLING') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started from Motor Stage: DISMANTLING';
                }
            } elseif ($name === 'After Dismantling') {
                if ($isRejected && !$dismantlingMechanicalDone) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($dismantlingMechanicalDone || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Section E (Inspection After Dismantling)';
                } elseif ($dismantlingDone || $motorStatus === 'DISMANTLING') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started after Dismantling';
                }
            } elseif ($name === 'Mechanical Measurement') {
                if ($isRejected && !$hasMechanicalMeasurement) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($hasMechanicalMeasurement || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Mechanical Measurement Report';
                } elseif ($dismantlingMechanicalDone) {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started after Dismantling inspection';
                }
            } elseif ($name === 'FIR Report') {
                if ($hasFirReport) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from FIR / Repair & Work Details';
                } elseif (!empty($report)) {
                    $desiredStatus = 'in_progress';
                    $remarks = 'FIR Report in progress';
                }
            } elseif ($name === 'Quotation Generated or Not?') {
                if ($jobQuotation) {
                    $desiredStatus = 'completed';
                    $remarks = "Auto-completed — Quotation {$jobQuotation->quotation_no} generated";
                } elseif ($isRejected) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                }
            } elseif (in_array($name, $rewindingStages, true)) {
                if ($rewindingExcludedByFir) {
                    $desiredStatus = 'skipped';
                    $remarks = $isRejected ? 'Skipped — motor rejected' : 'Skipped — rewinding not in job scope';
                } elseif ($name === 'Pre Rewinding Process') {
                    $explicit = $rewindingData['stage_stripping'] ?? null;
                    if (in_array($explicit, ['in_progress', 'completed'], true)) {
                        $desiredStatus = $explicit;
                        $remarks = 'Synced from Rewinding Specifications';
                    } elseif ($hasRewindingSpecs || in_array($motorStatus, ['VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true)) {
                        $desiredStatus = 'completed';
                        $remarks = 'Auto-completed from Rewinding Specifications';
                    } elseif ($motorStatus === 'REWINDING') {
                        $desiredStatus = 'in_progress';
                        $remarks = 'Auto-started from Motor Stage: REWINDING';
                    }
                } elseif ($name === 'Coil Winding & Insertion') {
                    $explicit = $rewindingData['stage_coil_winding'] ?? null;
                    if (in_array($explicit, ['in_progress', 'completed'], true)) {
                        $desiredStatus = $explicit;
                        $remarks = 'Synced from Rewinding Specifications';
                    } elseif ($hasCoilData || in_array($motorStatus, ['VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true)) {
                        $desiredStatus = 'completed';
                        $remarks = 'Auto-completed from Rewinding Coil Data';
                    } elseif ($hasRewindingSpecs || $motorStatus === 'REWINDING') {
                        $desiredStatus = 'in_progress';
                        $remarks = 'Auto-started from Rewinding / Motor Stage';
                    }
                } elseif ($name === 'Connection & Lacing') {
                    $explicit = $rewindingData['stage_connection_lacing'] ?? null;
                    if (in_array($explicit, ['in_progress', 'completed'], true)) {
                        $desiredStatus = $explicit;
                        $remarks = 'Synced from Rewinding Specifications';
                    } elseif ($hasConnData || in_array($motorStatus, ['VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true)) {
                        $desiredStatus = 'completed';
                        $remarks = 'Auto-completed from Rewinding Connection Data';
                    }
                } elseif ($name === 'Pre-varnish Testing (Surge/Resistance)') {
                    if ($hasPassedTest || in_array($motorStatus, ['VARNISHING_VPI', 'TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true)) {
                        $desiredStatus = 'completed';
                        $remarks = 'Auto-completed from Testing / Stage progression';
                    }
                } elseif ($name === 'VPI / Varnishing & Baking') {
                    if (in_array($motorStatus, ['TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true) || $isFinished) {
                        $desiredStatus = 'completed';
                        $remarks = 'Auto-completed from Stage progression';
                    } elseif ($motorStatus === 'VARNISHING_VPI') {
                        $desiredStatus = 'in_progress';
                        $remarks = 'Auto-started from Motor Stage: VARNISHING_VPI';
                    }
                }
            } elseif ($name === 'Mechanical Repair & Bearing Assembly') {
                if ($isRejected) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif (!$needsMechanical && $jobCard->mechanical_repair_required === false) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — no mechanical repair required';
                } elseif (in_array($motorStatus, ['TESTING', 'FINISHED', 'READY_FOR_DISPATCH', 'DISPATCHED'], true) || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Stage progression';
                } elseif (in_array($motorStatus, ['MECHANICAL_REPAIR', 'MACHINING'], true)) {
                    $desiredStatus = 'in_progress';
                    $remarks = "Auto-started from Motor Stage: {$motorStatus}";
                }
            } elseif ($name === 'Rotor Balancing') {
                if ($isRejected || $balancingReq === 'no') {
                    $desiredStatus = 'skipped';
                    $remarks = $isRejected ? 'Skipped — motor rejected' : 'Skipped — dynamic balancing not required';
                } elseif ($balancingResult === 'pass' || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Rotor Inspection & Dynamic Balancing (Pass)';
                } elseif ($motorStatus === 'BALANCING') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started from Motor Stage: BALANCING';
                }
            } elseif ($name === 'Final Assembly') {
                if ($isRejected) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($isFinished || $motorStatus === 'TESTING') {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed prior to Final Testing';
                }
            } elseif ($name === 'Final Testing (No Load, HV, IR)') {
                if ($isRejected) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($hasPassedTest || $isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Passed Test Record / Final Inspection';
                } elseif ($motorStatus === 'TESTING') {
                    $desiredStatus = 'in_progress';
                    $remarks = 'Auto-started from Motor Stage: TESTING';
                }
            } elseif (in_array($name, ['Painting & Finishing', 'Complete'], true)) {
                if ($isRejected) {
                    $desiredStatus = 'skipped';
                    $remarks = 'Skipped — motor rejected';
                } elseif ($isFinished) {
                    $desiredStatus = 'completed';
                    $remarks = 'Auto-completed from Final Inspection / Finished stage';
                }
            }

            if (!$act) {
                $act = ProcessActivity::create([
                    'job_card_id' => $jobCard->id,
                    'process_id' => $process->id,
                    'technician_id' => $jobCard->assigned_technician_id ?? $userId,
                    'status' => $desiredStatus,
                    'is_manual_override' => false,
                    'started_at' => in_array($desiredStatus, ['in_progress', 'completed'], true) ? $now : null,
                    'completed_at' => $desiredStatus === 'completed' ? $now : null,
                    'remarks' => $remarks,
                    'created_by' => $userId,
                    'organization_id' => $jobCard->organization_id,
                ]);
                $existing->put($process->id, $act);
                $created++;
            } else {
                if ($act->organization_id === null && $jobCard->organization_id) {
                    $act->organization_id = $jobCard->organization_id;
                }
                if ($act->status === 'completed' && $desiredStatus !== 'completed' && $desiredStatus !== 'skipped') {
                    $act->save();
                    continue;
                }
                $shouldResetAutoSkip = $act->status === 'skipped'
                    && $desiredStatus === 'pending'
                    && str_starts_with((string) $act->remarks, 'Skipped —');
                $staleSkipRemark = $desiredStatus !== 'skipped'
                    && str_starts_with((string) $act->remarks, 'Skipped —');
                if ($act->status !== $desiredStatus || $shouldResetAutoSkip || $staleSkipRemark) {
                    $act->status = $desiredStatus;
                    if (in_array($desiredStatus, ['in_progress', 'completed'], true)) {
                        $act->started_at = $act->started_at ?? $now;
                    }
                    if ($desiredStatus === 'completed') {
                        $act->completed_at = $act->completed_at ?? $now;
                    }
                    if ($desiredStatus === 'pending' && ($shouldResetAutoSkip || $staleSkipRemark)) {
                        $act->remarks = $remarks;
                        $act->started_at = null;
                        $act->completed_at = null;
                    } elseif ($staleSkipRemark) {
                        $act->remarks = $remarks;
                    } elseif ($remarks !== null) {
                        $act->remarks = $remarks;
                    }
                    $act->save();
                    $updated++;
                } elseif ($act->isDirty()) {
                    $act->save();
                    $updated++;
                }
            }
        }

        // Auto-advance the next pending stage to in_progress if a prior stage is completed and none is currently in_progress
        if (!$isRejected && !$isFinished) {
            $hasInProgress = $existing->contains(fn ($a) => $a->status === 'in_progress');
            $hasCompleted = $existing->contains(fn ($a) => $a->status === 'completed');
            if (!$hasInProgress && $hasCompleted) {
                foreach ($processes as $process) {
                    $act = $existing->get($process->id);
                    if ($act && !$act->is_manual_override && $act->status === 'pending') {
                        $act->status = 'in_progress';
                        $act->started_at = $act->started_at ?? $now;
                        $act->remarks = $act->remarks ?: 'Auto-started as next active stage';
                        $act->save();
                        $updated++;
                        break;
                    }
                }
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }

    public static function defaultWorkCoverage(): array
    {
        return [
            'Inspection & Pre-Repair Testing (IR, PI, WR, Continuity)',
            'Rewinding / Overhauling as per FIR',
            'Machining / Restoration (as listed)',
            'Component Replacement (as listed)',
            'Varnish / VPI Treatment',
            'Rotor Balancing with Report',
            'Final Assembly, Testing & Trial Run',
        ];
    }

    public static function defaultExclusions(): array
    {
        return [
            'Unlisted repair / replacement items',
            'Major core (lamination) repair or restacking',
            'Any additional damage found during execution (shall be quoted separately)',
            'Taxes other than GST, if any',
        ];
    }

    public static function defaultTermsConditions(): array
    {
        return [
            'Price validity : 15 Days from date of quotation.',
            'Delivery : 7 - 10 Working Days after approval & PO.',
            'Payment : As per mutually agreed terms.',
            'Warranty : 6 Months from the date of supply / commissioning.',
            'All works will be carried out as per Approved SOP (AMNS) and applicable standards.',
        ];
    }

    /**
     * Build Quotation line items from the checked "For Quotation" items in FIR (Repair & Work Details).
     */
    public static function buildQuotationItemsFromJobCard(JobCard $jobCard): array
    {
        $report = is_array($jobCard->repair_report_data) ? $jobCard->repair_report_data : [];
        $vi = $report['visual_inspection'] ?? [];
        $dm = $report['dismantling_mechanical'] ?? [];
        $sr = $report['shaft_repair_scope'] ?? [];
        $rb = $report['rotor_balancing'] ?? [];
        $md = $report['motor_details'] ?? [];

        $items = [];
        $visualCfg = self::visualInspectionItems();
        $dismantleCfg = self::dismantlingMechanicalItems();
        $shaftCfg = self::shaftRepairScopeOptions();

        // 1. Section E: Dismantling Mechanical items checked For Quotation
        foreach ($dismantleCfg as $key => $cfg) {
            if (empty($dm[$key]['for_quotation'])) {
                continue;
            }
            $obs = trim((string) ($dm[$key]['observation'] ?? ''));
            $cond = trim((string) ($dm[$key]['condition'] ?? ''));
            $reason = $obs !== '' ? $obs : ($cond !== '' ? $cond : 'Damaged / requires attention');

            if ($key === 'stator_winding') {
                $items[] = [
                    'category' => 'Rewinding',
                    'description' => 'Stator Rewinding (Complete)',
                    'fir_observation' => $reason,
                    'work_type' => 'Rewinding',
                    'remarks' => '',
                ];
            } elseif (in_array($key, ['de_side_bearing', 'nde_side_bearing'], true)) {
                $bearingNo = $key === 'de_side_bearing'
                    ? ($jobCard->motor?->bearing_number ? ' – ' . $jobCard->motor->bearing_number : '')
                    : ($jobCard->motor?->bearing_number_nde ? ' – ' . $jobCard->motor->bearing_number_nde : '');
                $items[] = [
                    'category' => 'Replacement',
                    'description' => ($key === 'de_side_bearing' ? 'DE Bearing' : 'NDE Bearing') . $bearingNo,
                    'fir_observation' => $reason,
                    'work_type' => 'Replacement',
                    'remarks' => '',
                ];
            } else {
                $items[] = [
                    'category' => str_contains($key, 'shaft') || str_contains($key, 'housing') || str_contains($key, 'key') || str_contains($key, 'coupling')
                        ? 'Machining'
                        : 'Replacement',
                    'description' => $cfg['label'] . ' Repair / Replacement',
                    'fir_observation' => $reason,
                    'work_type' => str_contains($key, 'shaft') || str_contains($key, 'housing') ? 'Machining' : 'Replacement',
                    'remarks' => '',
                ];
            }
        }

        // 2. Section B: Visual Inspection items checked For Quotation
        foreach ($visualCfg as $key => $cfg) {
            if (empty($vi[$key]['for_quotation'])) {
                continue;
            }
            $obs = trim((string) ($vi[$key]['observation'] ?? ''));
            $cond = trim((string) ($vi[$key]['condition'] ?? ''));
            $reason = $obs !== '' ? $obs : ($cond !== '' ? $cond : 'Damaged / requires replacement');

            $items[] = [
                'category' => 'Replacement',
                'description' => $cfg['label'] . ($key === 'cooling_fan' ? ' (Blower)' : ''),
                'fir_observation' => $reason,
                'work_type' => 'Replacement',
                'remarks' => '',
            ];
        }

        // Custom Section E & B items checked For Quotation
        foreach ((array) ($dm['custom'] ?? []) as $cRow) {
            if (empty($cRow['for_quotation'])) {
                continue;
            }
            $label = trim((string) ($cRow['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $obs = trim((string) ($cRow['observation'] ?? ''));
            $cond = trim((string) ($cRow['condition'] ?? ''));
            $reason = $obs !== '' ? $obs : ($cond !== '' ? $cond : 'Damaged / requires attention');
            $items[] = [
                'category' => 'Replacement',
                'description' => $label . ' Repair / Replacement',
                'fir_observation' => $reason,
                'work_type' => 'Replacement',
                'remarks' => '',
            ];
        }
        foreach ((array) ($vi['custom'] ?? []) as $cRow) {
            if (empty($cRow['for_quotation'])) {
                continue;
            }
            $label = trim((string) ($cRow['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $obs = trim((string) ($cRow['observation'] ?? ''));
            $cond = trim((string) ($cRow['condition'] ?? ''));
            $reason = $obs !== '' ? $obs : ($cond !== '' ? $cond : 'Damaged / requires replacement');
            $items[] = [
                'category' => 'Replacement',
                'description' => $label,
                'fir_observation' => $reason,
                'work_type' => 'Replacement',
                'remarks' => '',
            ];
        }

        // 3. Section G: Shaft & Component Repair Scope items checked For Quotation
        $shaftForQuote = (array) ($sr['for_quotation'] ?? []);
        foreach ($shaftCfg as $key => $label) {
            if (empty($shaftForQuote[$key])) {
                continue;
            }
            $items[] = [
                'category' => 'Machining',
                'description' => $label,
                'fir_observation' => 'Required as per Shaft & Component Repair Scope',
                'work_type' => 'Machining',
                'remarks' => '',
            ];
        }
        if (!empty($sr['for_quotation']['others']) && !empty($sr['others_text'])) {
            $items[] = [
                'category' => 'Machining',
                'description' => trim((string) $sr['others_text']),
                'fir_observation' => 'As per FIR Shaft & Component Scope',
                'work_type' => 'Machining',
                'remarks' => '',
            ];
        }
        foreach ((array) ($sr['custom'] ?? []) as $cRow) {
            if (empty($cRow['for_quotation'])) {
                continue;
            }
            $label = trim((string) ($cRow['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $items[] = [
                'category' => 'Machining',
                'description' => $label,
                'fir_observation' => 'Required as per Shaft & Component Repair Scope',
                'work_type' => 'Machining',
                'remarks' => '',
            ];
        }

        // 4. Section H: Dynamic Balancing if required
        if (strtolower((string) ($rb['balancing_required'] ?? '')) === 'yes') {
            $items[] = [
                'category' => 'Service',
                'description' => 'Dynamic Balancing of Rotor',
                'fir_observation' => 'Balancing required',
                'work_type' => 'Balancing',
                'remarks' => '',
            ];
        }

        return $items;
    }
}

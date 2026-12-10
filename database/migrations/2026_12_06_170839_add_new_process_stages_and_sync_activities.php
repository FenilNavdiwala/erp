<?php

use App\Models\JobCard;
use App\Services\RepairWorkDetailsConfig;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $stages = [
        ['name' => 'Visual Inspection', 'sequence_order' => 1],
        ['name' => 'Electrical Measurement', 'sequence_order' => 2],
        ['name' => 'Dismantling', 'sequence_order' => 3],
        ['name' => 'After Dismantling', 'sequence_order' => 4],
        ['name' => 'Mechanical Measurement', 'sequence_order' => 5],
        ['name' => 'FIR Report', 'sequence_order' => 6],
        ['name' => 'Quotation Generated or Not?', 'sequence_order' => 7],
        ['name' => 'Pre Rewinding Process', 'sequence_order' => 8],
        ['name' => 'Coil Winding & Insertion', 'sequence_order' => 9],
        ['name' => 'Connection & Lacing', 'sequence_order' => 10],
        ['name' => 'Pre-varnish Testing (Surge/Resistance)', 'sequence_order' => 11],
        ['name' => 'VPI / Varnishing & Baking', 'sequence_order' => 12],
        ['name' => 'Mechanical Repair & Bearing Assembly', 'sequence_order' => 13],
        ['name' => 'Rotor Balancing', 'sequence_order' => 14],
        ['name' => 'Final Assembly', 'sequence_order' => 15],
        ['name' => 'Final Testing (No Load, HV, IR)', 'sequence_order' => 16],
        ['name' => 'Painting & Finishing', 'sequence_order' => 17],
        ['name' => 'Complete', 'sequence_order' => 18],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $orgIds = DB::table('processes')->distinct()->pluck('organization_id')->all();
        if (empty($orgIds)) {
            $orgIds = [null];
        }

        $now = now();
        foreach ($orgIds as $orgId) {
            foreach ($this->stages as $stage) {
                $existing = DB::table('processes')
                    ->where('name', $stage['name'])
                    ->when($orgId === null, fn ($q) => $q->whereNull('organization_id'), fn ($q) => $q->where('organization_id', $orgId))
                    ->first();

                if ($existing) {
                    DB::table('processes')
                        ->where('id', $existing->id)
                        ->update([
                            'sequence_order' => $stage['sequence_order'],
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('processes')->insert([
                        'name' => $stage['name'],
                        'sequence_order' => $stage['sequence_order'],
                        'is_active' => true,
                        'organization_id' => $orgId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        JobCard::withoutGlobalScopes()
            ->with(['motor', 'testRecords'])
            ->chunkById(100, function ($jobCards) {
                foreach ($jobCards as $jobCard) {
                    RepairWorkDetailsConfig::syncProcessActivities($jobCard);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $addedNames = [
            'Electrical Measurement',
            'After Dismantling',
            'Mechanical Measurement',
            'FIR Report',
            'Quotation Generated or Not?',
        ];

        $addedIds = DB::table('processes')->whereIn('name', $addedNames)->pluck('id')->all();
        if (!empty($addedIds)) {
            DB::table('process_activities')->whereIn('process_id', $addedIds)->delete();
            DB::table('processes')->whereIn('id', $addedIds)->delete();
        }
    }
};

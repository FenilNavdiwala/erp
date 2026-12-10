<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Material;
use App\Models\Process;
use App\Models\Reason;
use App\Models\User;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();
        $adminId = $admin ? $admin->id : null;

        // 1. Locations
        $locations = [
            ['code' => 'LOC-STORE', 'name' => 'Main Material Store', 'description' => 'Raw material and copper storage'],
            ['code' => 'LOC-INSP', 'name' => 'Inspection Bay', 'description' => 'Initial motor inspection area'],
            ['code' => 'LOC-DISM', 'name' => 'Dismantling Area', 'description' => 'Motor stripping and dismantling'],
            ['code' => 'LOC-REWIND', 'name' => 'Rewinding Workshop', 'description' => 'Coil winding and slot insertion'],
            ['code' => 'LOC-MECH', 'name' => 'Mechanical Bay', 'description' => 'Bearing replacement, machining, shaft works'],
            ['code' => 'LOC-VPI', 'name' => 'Varnishing & VPI Section', 'description' => 'Varnish impregnation and baking oven'],
            ['code' => 'LOC-TEST', 'name' => 'Testing Station', 'description' => 'No-load, resistance, and HV test bay'],
            ['code' => 'LOC-FINISH', 'name' => 'Finished Motor Store', 'description' => 'Completed motors awaiting dispatch'],
            ['code' => 'LOC-DISP', 'name' => 'Dispatch Bay', 'description' => 'Packaging and outward dispatch bay'],
        ];

        foreach ($locations as $loc) {
            Location::firstOrCreate(
                ['code' => $loc['code']],
                [
                    'name' => $loc['name'],
                    'description' => $loc['description'],
                    'is_active' => true,
                    'created_by' => $adminId,
                ]
            );
        }

        // 2. Processes
        $processes = [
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

        foreach ($processes as $proc) {
            Process::firstOrCreate(
                ['name' => $proc['name']],
                [
                    'sequence_order' => $proc['sequence_order'],
                    'is_active' => true,
                    'created_by' => $adminId,
                ]
            );
        }

        // 3. Reasons
        $reasons = [
            ['type' => 'adjustment', 'description' => 'Physical count variance during daily audit'],
            ['type' => 'adjustment', 'description' => 'Damaged in store handling'],
            ['type' => 'scrap', 'description' => 'Old burnt copper stripped from motor'],
            ['type' => 'scrap', 'description' => 'Defective wire scrap during winding'],
            ['type' => 'return', 'description' => 'Excess copper reel returned from job'],
            ['type' => 'return', 'description' => 'Surplus insulation material returned'],
            ['type' => 'rework', 'description' => 'Failed insulation resistance (IR) test'],
            ['type' => 'rework', 'description' => 'Phase resistance imbalance out of tolerance'],
            ['type' => 'rework', 'description' => 'Excessive vibration or bearing noise'],
            ['type' => 'cancellation', 'description' => 'Customer cancelled repair estimate'],
            ['type' => 'cancellation', 'description' => 'Motor core damaged beyond economic repair'],
            ['type' => 'correction', 'description' => 'Accidental wrong status marked'],
        ];

        foreach ($reasons as $r) {
            Reason::firstOrCreate(
                ['type' => $r['type'], 'description' => $r['description']],
                [
                    'is_active' => true,
                    'created_by' => $adminId,
                ]
            );
        }

        // 4. Sample Materials
        $categoryIds = \App\Models\MaterialCategory::pluck('id', 'slug');
        $materials = [
            [
                'code' => 'MAT-COPPER-18',
                'name' => 'Dual Coated Enamelled Copper Wire SWG 18',
                'category_id' => $categoryIds['copper'],
                'unit' => 'kg',
                'swg_gauge' => '18',
                'diameter' => 1.219,
                'min_stock_level' => 25.0,
                'reorder_level' => 50.0,
            ],
            [
                'code' => 'MAT-COPPER-19',
                'name' => 'Dual Coated Enamelled Copper Wire SWG 19',
                'category_id' => $categoryIds['copper'],
                'unit' => 'kg',
                'swg_gauge' => '19',
                'diameter' => 1.016,
                'min_stock_level' => 25.0,
                'reorder_level' => 50.0,
            ],
            [
                'code' => 'MAT-COPPER-20',
                'name' => 'Dual Coated Enamelled Copper Wire SWG 20',
                'category_id' => $categoryIds['copper'],
                'unit' => 'kg',
                'swg_gauge' => '20',
                'diameter' => 0.914,
                'min_stock_level' => 25.0,
                'reorder_level' => 50.0,
            ],
            [
                'code' => 'MAT-COPPER-21',
                'name' => 'Dual Coated Enamelled Copper Wire SWG 21',
                'category_id' => $categoryIds['copper'],
                'unit' => 'kg',
                'swg_gauge' => '21',
                'diameter' => 0.813,
                'min_stock_level' => 20.0,
                'reorder_level' => 40.0,
            ],
            [
                'code' => 'MAT-INS-NOMEX',
                'name' => 'Nomex Slot Insulation Paper 0.25mm',
                'category_id' => $categoryIds['insulation'],
                'unit' => 'mtr',
                'min_stock_level' => 10.0,
                'reorder_level' => 30.0,
            ],
            [
                'code' => 'MAT-VAR-CLASS-H',
                'name' => 'Class H Impregnating Varnish',
                'category_id' => $categoryIds['varnish'],
                'unit' => 'ltr',
                'min_stock_level' => 15.0,
                'reorder_level' => 30.0,
            ],
            [
                'code' => 'MAT-BRG-6308-2RS',
                'name' => 'Deep Groove Ball Bearing 6308-2RS (SKF)',
                'category_id' => $categoryIds['bearing'],
                'unit' => 'pcs',
                'min_stock_level' => 4.0,
                'reorder_level' => 10.0,
            ],
        ];

        foreach ($materials as $mat) {
            Material::firstOrCreate(
                ['code' => $mat['code']],
                array_merge($mat, [
                    'is_active' => true,
                    'created_by' => $adminId,
                ])
            );
        }
    }
}

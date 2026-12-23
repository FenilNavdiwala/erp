<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $organizationId = DB::table('organizations')->orderBy('id')->value('id');
        if (!$organizationId) {
            return;
        }

        $tables = [
            'audit_logs',
            'locations',
            'material_categories',
            'material_lots',
            'material_sizes',
            'materials',
            'motor_change_histories',
            'process_activities',
            'quotation_items',
            'quotations',
            'reasons',
            'stock_transactions',
            'suppliers',
            'workshop_alerts',
            'customers',
            'motors',
            'job_cards',
            'processes',
            'vendor_work_prices',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'organization_id')) {
                DB::table($table)->whereNull('organization_id')->update(['organization_id' => $organizationId]);
            }
        }
    }

    public function down(): void
    {
        // Live organization assignment is retained.
    }
};

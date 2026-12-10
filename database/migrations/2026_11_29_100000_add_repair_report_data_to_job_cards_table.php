<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            if (!Schema::hasColumn('job_cards', 'repair_report_data')) {
                $table->json('repair_report_data')->nullable()->after('section_checklist');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            if (Schema::hasColumn('job_cards', 'repair_report_data')) {
                $table->dropColumn('repair_report_data');
            }
        });
    }
};

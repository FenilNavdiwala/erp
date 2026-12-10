<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->string('motor_type', 60)->nullable()->after('motor_id');
            $table->json('section_checklist')->nullable()->after('mechanical_repair_required');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->dropColumn(['motor_type', 'section_checklist']);
        });
    }
};

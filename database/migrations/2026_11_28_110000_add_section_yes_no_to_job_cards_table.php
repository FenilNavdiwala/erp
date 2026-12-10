<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->boolean('initial_inspection_done')->nullable()->after('inspection_remarks');
            $table->boolean('dismantling_required')->nullable()->after('dismantling_observations');
            $table->boolean('rewinding_required')->nullable()->after('winding_details');
            $table->boolean('mechanical_repair_required')->nullable()->after('mechanical_work');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->dropColumn([
                'initial_inspection_done',
                'dismantling_required',
                'rewinding_required',
                'mechanical_repair_required',
            ]);
        });
    }
};

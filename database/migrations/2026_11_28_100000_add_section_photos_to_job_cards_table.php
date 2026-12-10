<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->json('initial_inspection_photos')->nullable()->after('inspection_remarks');
            $table->json('dismantling_photos')->nullable()->after('dismantling_observations');
            $table->json('winding_photos')->nullable()->after('winding_details');
            $table->json('mechanical_photos')->nullable()->after('mechanical_work');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table) {
            $table->dropColumn([
                'initial_inspection_photos',
                'dismantling_photos',
                'winding_photos',
                'mechanical_photos',
            ]);
        });
    }
};

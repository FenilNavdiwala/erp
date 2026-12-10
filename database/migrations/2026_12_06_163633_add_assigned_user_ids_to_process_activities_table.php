<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('process_activities', function (Blueprint $table) {
            $table->json('assigned_user_ids')->nullable()->after('technician_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('process_activities', function (Blueprint $table) {
            $table->dropColumn('assigned_user_ids');
        });
    }
};

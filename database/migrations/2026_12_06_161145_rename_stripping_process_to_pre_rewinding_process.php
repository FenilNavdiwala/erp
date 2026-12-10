<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('processes')
            ->where('name', 'Stripping, Core Cleaning & Slot Insulation')
            ->update(['name' => 'Pre Rewinding Process']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('processes')
            ->where('name', 'Pre Rewinding Process')
            ->update(['name' => 'Stripping, Core Cleaning & Slot Insulation']);
    }
};

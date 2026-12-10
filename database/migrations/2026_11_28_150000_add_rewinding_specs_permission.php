<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('permissions')->where('name', 'rewinding_specs.view')->exists();
        if (!$exists) {
            DB::table('permissions')->insert([
                'name' => 'rewinding_specs.view',
                'display_name' => 'Rewinding Specifications Module',
                'module' => 'Job Cards',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'rewinding_specs.view')->delete();
    }
};

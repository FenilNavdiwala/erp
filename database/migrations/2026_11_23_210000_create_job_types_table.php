<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('job_types')->insert([
            ['code' => 'rewinding', 'name' => 'Rewinding', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'repair', 'name' => 'Mechanical Repair', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'overhaul', 'name' => 'General Overhaul & Service', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('motors', function (Blueprint $table) {
            $table->string('job_type', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->enum('job_type', ['rewinding', 'repair', 'overhaul'])->change();
        });

        Schema::dropIfExists('job_types');
    }
};

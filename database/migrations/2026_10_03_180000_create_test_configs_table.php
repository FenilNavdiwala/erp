<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_configs', function (Blueprint $table) {
            $table->id();
            $table->enum('job_type', ['rewinding', 'repair', 'overhaul']);
            $table->string('field_name', 50);
            $table->string('label', 120);
            $table->boolean('is_mandatory')->default(false);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['job_type', 'field_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_configs');
    }
};

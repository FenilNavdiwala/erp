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
        Schema::create('test_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_card_id')->constrained('job_cards')->cascadeOnDelete();
            $table->foreignId('motor_id')->constrained('motors')->cascadeOnDelete();
            $table->string('insulation_resistance', 50)->nullable();
            $table->string('winding_resistance', 50)->nullable();
            $table->string('no_load_current', 50)->nullable();
            $table->string('voltage', 50)->nullable();
            $table->string('current_phase_balance', 50)->nullable();
            $table->string('rpm', 50)->nullable();
            $table->string('vibration', 50)->nullable();
            $table->string('temperature', 50)->nullable();
            $table->string('high_voltage_test', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->enum('result', ['pass', 'fail', 'rework']);
            $table->foreignId('tested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tested_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('test_records');
    }
};

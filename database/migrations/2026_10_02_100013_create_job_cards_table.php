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
        Schema::create('job_cards', function (Blueprint $table) {
            $table->id();
            $table->string('job_id', 30)->unique();
            $table->foreignId('motor_id')->unique()->constrained('motors')->cascadeOnDelete();
            $table->text('initial_condition')->nullable();
            $table->text('inspection_remarks')->nullable();
            $table->dateTime('dismantling_date')->nullable();
            $table->foreignId('dismantling_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('dismantling_observations')->nullable();
            $table->text('winding_details')->nullable();
            $table->text('mechanical_work')->nullable();
            $table->text('final_inspection_remarks')->nullable();
            $table->foreignId('final_inspection_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('final_inspection_date')->nullable();
            $table->enum('status', ['open', 'in_progress', 'completed', 'closed', 'cancelled'])->default('open');
            $table->foreignId('cancellation_reason_id')->nullable()->constrained('reasons')->nullOnDelete();
            $table->text('cancellation_remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_cards');
    }
};

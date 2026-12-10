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
        Schema::create('motors', function (Blueprint $table) {
            $table->id();
            $table->string('motor_id', 30)->unique();
            $table->string('barcode', 100)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('customer_serial_no', 100)->nullable();
            $table->string('make', 100);
            $table->string('model', 100)->nullable();
            $table->decimal('rating_kw', 10, 2)->nullable();
            $table->decimal('rating_hp', 10, 2)->nullable();
            $table->integer('rpm')->nullable();
            $table->string('voltage', 20)->nullable();
            $table->string('current_rating', 20)->nullable();
            $table->string('frame_size', 30)->nullable();
            $table->string('job_type', 50);
            $table->text('complaint');
            $table->enum('status', [
                'RECEIVED',
                'INSPECTION',
                'DISMANTLING',
                'REWINDING',
                'MECHANICAL_REPAIR',
                'MACHINING',
                'BALANCING',
                'VARNISHING_VPI',
                'TESTING',
                'REWORK',
                'FINISHED',
                'READY_FOR_DISPATCH',
                'DISPATCHED',
                'CANCELLED'
            ])->default('RECEIVED');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->dateTime('received_date');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('photos')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motors');
    }
};

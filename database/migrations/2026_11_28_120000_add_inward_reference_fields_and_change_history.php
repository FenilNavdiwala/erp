<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->string('vendor_number', 50)->nullable()->after('customer_serial_no');
            $table->string('gate_pass_number', 50)->nullable()->after('vendor_number');
            $table->string('plant_area', 100)->nullable()->after('gate_pass_number');
            $table->string('vendor_code', 50)->nullable()->after('plant_area');
            $table->string('work_order_number', 50)->nullable()->after('vendor_code');
            $table->string('motor_serial_no', 100)->nullable()->after('job_type');
        });

        Schema::create('motor_change_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('motor_id')->constrained('motors')->cascadeOnDelete();
            $table->string('section', 30);
            $table->string('field_name', 80);
            $table->text('previous_value')->nullable();
            $table->text('updated_value')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->index(['motor_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motor_change_histories');

        Schema::table('motors', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_number',
                'gate_pass_number',
                'plant_area',
                'vendor_code',
                'work_order_number',
                'motor_serial_no',
            ]);
        });
    }
};

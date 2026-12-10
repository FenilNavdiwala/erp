<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->date('work_order_date')->nullable()->after('work_order_number');
            $table->date('gate_pass_date')->nullable()->after('work_order_date');
            $table->text('extra_details')->nullable()->after('gate_pass_date');
        });
    }

    public function down(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->dropColumn(['work_order_date', 'gate_pass_date', 'extra_details']);
        });
    }
};

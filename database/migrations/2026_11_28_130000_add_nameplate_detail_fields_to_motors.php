<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->string('party_item_code', 100)->nullable()->after('motor_serial_no');
            $table->string('bearing_number', 100)->nullable()->after('party_item_code');
            $table->string('bearing_type', 100)->nullable()->after('bearing_number');
            $table->text('technical_specifications')->nullable()->after('bearing_type');
            $table->string('insulation_class', 20)->nullable()->after('technical_specifications');
        });
    }

    public function down(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->dropColumn([
                'party_item_code',
                'bearing_number',
                'bearing_type',
                'technical_specifications',
                'insulation_class',
            ]);
        });
    }
};

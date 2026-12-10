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
        Schema::create('stock_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reconciliation_id')->constrained('stock_reconciliations')->cascadeOnDelete();
            $table->foreignId('material_lot_id')->nullable()->constrained('material_lots')->nullOnDelete();
            $table->foreignId('motor_id')->nullable()->constrained('motors')->nullOnDelete();
            $table->decimal('system_quantity', 12, 3)->nullable();
            $table->decimal('physical_quantity', 12, 3)->nullable();
            $table->decimal('difference', 12, 3)->nullable();
            $table->enum('item_type', ['material', 'motor']);
            $table->boolean('is_matched')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_reconciliation_items');
    }
};

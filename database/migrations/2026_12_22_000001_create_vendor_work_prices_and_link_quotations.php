<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_work_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('category', 50);
            $table->string('description', 255);
            $table->string('work_type', 60)->nullable();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20)->default('Job');
            $table->decimal('rate', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'category', 'description']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('quotations', 'supplier_id')) {
                $table->foreignId('supplier_id')->nullable()->after('job_card_id')->constrained('suppliers')->nullOnDelete();
            }
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            if (!Schema::hasColumn('quotation_items', 'vendor_work_price_id')) {
                $table->foreignId('vendor_work_price_id')->nullable()->after('material_id')->constrained('vendor_work_prices')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            if (Schema::hasColumn('quotation_items', 'vendor_work_price_id')) {
                $table->dropConstrainedForeignId('vendor_work_price_id');
            }
        });

        Schema::table('quotations', function (Blueprint $table) {
            if (Schema::hasColumn('quotations', 'supplier_id')) {
                $table->dropConstrainedForeignId('supplier_id');
            }
        });

        Schema::dropIfExists('vendor_work_prices');
    }
};

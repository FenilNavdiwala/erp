<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('quotations', 'fir_ref_no')) {
                $table->string('fir_ref_no', 60)->nullable()->after('job_card_id');
            }
            if (!Schema::hasColumn('quotations', 'customer_ref_no')) {
                $table->string('customer_ref_no', 100)->nullable()->after('fir_ref_no');
            }
            if (!Schema::hasColumn('quotations', 'subject')) {
                $table->string('subject', 255)->nullable()->after('customer_ref_no');
            }
            if (!Schema::hasColumn('quotations', 'work_coverage')) {
                $table->json('work_coverage')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('quotations', 'exclusions')) {
                $table->json('exclusions')->nullable()->after('work_coverage');
            }
            if (!Schema::hasColumn('quotations', 'terms_conditions')) {
                $table->json('terms_conditions')->nullable()->after('exclusions');
            }
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            if (!Schema::hasColumn('quotation_items', 'category')) {
                $table->string('category', 50)->nullable()->after('material_id');
            }
            if (!Schema::hasColumn('quotation_items', 'fir_observation')) {
                $table->string('fir_observation', 255)->nullable()->after('description');
            }
            if (!Schema::hasColumn('quotation_items', 'work_type')) {
                $table->string('work_type', 60)->nullable()->after('fir_observation');
            }
            if (!Schema::hasColumn('quotation_items', 'remarks')) {
                $table->string('remarks', 255)->nullable()->after('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $cols = array_filter(['fir_ref_no', 'customer_ref_no', 'subject', 'work_coverage', 'exclusions', 'terms_conditions'], fn ($c) => Schema::hasColumn('quotations', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $cols = array_filter(['category', 'fir_observation', 'work_type', 'remarks'], fn ($c) => Schema::hasColumn('quotation_items', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};

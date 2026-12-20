<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('material_categories', 'parent_id')) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('material_categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('material_categories', 'code')) {
                $table->string('code', 20)->nullable()->after('parent_id');
            }
        });

        Schema::table('materials', function (Blueprint $table) {
            if (! Schema::hasColumn('materials', 'subcategory_id')) {
                $table->foreignId('subcategory_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('material_categories')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            if (Schema::hasColumn('materials', 'subcategory_id')) {
                $table->dropConstrainedForeignId('subcategory_id');
            }
        });

        Schema::table('material_categories', function (Blueprint $table) {
            if (Schema::hasColumn('material_categories', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }

            if (Schema::hasColumn('material_categories', 'code')) {
                $table->dropColumn('code');
            }
        });
    }
};

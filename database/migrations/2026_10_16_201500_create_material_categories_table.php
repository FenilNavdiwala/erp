<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        foreach ([
            'copper' => 'Copper Wire',
            'insulation' => 'Insulation',
            'bearing' => 'Bearings',
            'sleeve' => 'Sleeves',
            'varnish' => 'Varnish / Resin',
            'consumable' => 'Consumables',
            'other' => 'Other',
        ] as $slug => $name) {
            DB::table('material_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('name')->constrained('material_categories');
        });

        $ids = DB::table('material_categories')->pluck('id', 'slug');
        foreach ($ids as $slug => $id) {
            DB::table('materials')->where('category', $slug)->update(['category_id' => $id]);
        }
        DB::table('materials')->whereNull('category_id')->update(['category_id' => $ids['other']]);

        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->string('category', 30)->nullable()->after('name');
        });

        $slugs = DB::table('material_categories')->pluck('slug', 'id');
        foreach ($slugs as $id => $slug) {
            DB::table('materials')->where('category_id', $id)->update(['category' => $slug]);
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('material_categories');
    }
};

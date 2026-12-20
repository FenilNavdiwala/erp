<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_transactions MODIFY COLUMN type ENUM('inward', 'issue', 'return', 'adjustment', 'scrap', 'transfer') NOT NULL");
        }

        if (DB::getDriverName() === 'sqlite') {
            // Fresh sqlite schemas already include transfer from the create migration.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_transactions MODIFY COLUMN type ENUM('inward', 'issue', 'return', 'adjustment', 'scrap') NOT NULL");
        }
    }
};

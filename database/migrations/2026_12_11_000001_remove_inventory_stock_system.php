<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep legacy data available for rollback or later audit instead of
        // permanently dropping the removed inventory module's tables.
        foreach (['stock_movements', 'inventory_transactions', 'inventory_items', 'inventory_categories'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $archive = $table.'_archive';
            if (Schema::hasTable($archive)) {
                throw new RuntimeException("Cannot archive {$table}: {$archive} already exists.");
            }

            Schema::rename($table, $archive);
        }
    }

    public function down(): void
    {
        // Restore parent tables before child tables so legacy foreign keys
        // can resolve their original targets during rollback.
        foreach (['inventory_categories', 'inventory_items', 'inventory_transactions', 'stock_movements'] as $table) {
            $archive = $table.'_archive';
            if (! Schema::hasTable($archive)) {
                continue;
            }
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Cannot restore {$archive}: {$table} already exists.");
            }

            Schema::rename($archive, $table);
        }
    }
};

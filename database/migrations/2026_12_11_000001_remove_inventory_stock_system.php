<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // I-archive muna ang lumang inventory tables para puwedeng i-rollback o balikan sa audit.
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
        // Ibalik muna ang parent tables bago ang child tables para tama pa rin ang foreign keys.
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

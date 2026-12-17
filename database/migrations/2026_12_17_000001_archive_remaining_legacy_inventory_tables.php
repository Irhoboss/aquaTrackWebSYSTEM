<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES_TO_ARCHIVE = [
        'stock_movements',
        'inventory_transactions',
        'inventory_items',
        'inventory_categories',
    ];

    public function up(): void
    {
        foreach (self::TABLES_TO_ARCHIVE as $table) {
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
        foreach (array_reverse(self::TABLES_TO_ARCHIVE) as $table) {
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

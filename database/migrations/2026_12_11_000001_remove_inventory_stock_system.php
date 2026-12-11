<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['stock_movements', 'inventory_transactions', 'inventory_items', 'inventory_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // Inventory and stock movement tables are intentionally removed.
    }
};

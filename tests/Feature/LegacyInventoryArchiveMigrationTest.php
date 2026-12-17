<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyInventoryArchiveMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_inventory_tables_are_archived_and_restored_on_rollback(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('inventory_categories');
            $table->string('name');
        });
        Schema::create('inventory_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items');
            $table->unsignedInteger('quantity');
        });
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('inventory_transactions');
            $table->string('note');
        });

        DB::table('inventory_categories')->insert(['id' => 1, 'name' => 'Legacy']);
        DB::table('inventory_items')->insert(['id' => 1, 'category_id' => 1, 'name' => 'Legacy item']);
        DB::table('inventory_transactions')->insert(['id' => 1, 'item_id' => 1, 'quantity' => 3]);
        DB::table('stock_movements')->insert(['id' => 1, 'transaction_id' => 1, 'note' => 'Keep this record']);

        $migration = require database_path('migrations/2026_12_17_000001_archive_remaining_legacy_inventory_tables.php');
        $migration->up();

        $this->assertDatabaseHas('stock_movements_archive', ['note' => 'Keep this record']);
        $this->assertDatabaseHas('inventory_items_archive', ['name' => 'Legacy item']);
        $this->assertFalse(Schema::hasTable('stock_movements'));

        $migration->down();

        $this->assertDatabaseHas('stock_movements', ['note' => 'Keep this record']);
        $this->assertDatabaseHas('inventory_items', ['name' => 'Legacy item']);
        $this->assertFalse(Schema::hasTable('stock_movements_archive'));
    }
}

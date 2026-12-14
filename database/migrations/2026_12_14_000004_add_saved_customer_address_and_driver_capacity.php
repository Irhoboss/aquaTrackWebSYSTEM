<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'default_delivery_address')) $table->text('default_delivery_address')->nullable();
            if (! Schema::hasColumn('users', 'default_delivery_notes')) $table->text('default_delivery_notes')->nullable();
            if (! Schema::hasColumn('users', 'vehicle_capacity_gallons')) $table->unsignedSmallInteger('vehicle_capacity_gallons')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['default_delivery_address', 'default_delivery_notes', 'vehicle_capacity_gallons'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
    }
};

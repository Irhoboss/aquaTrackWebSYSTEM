<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'assigned_driver_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('assigned_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('assigned_driver_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('orders', 'assigned_driver_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['assigned_driver_id']);
            $table->dropIndex(['assigned_driver_id']);
            $table->dropColumn('assigned_driver_id');
        });
    }
};

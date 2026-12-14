<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'duty_status')) $table->string('duty_status', 20)->default('off_duty');
            if (! Schema::hasColumn('users', 'vehicle_info')) $table->string('vehicle_info', 120)->nullable();
            if (! Schema::hasColumn('users', 'vehicle_route')) $table->string('vehicle_route', 180)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['duty_status', 'vehicle_info', 'vehicle_route'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
    }
};

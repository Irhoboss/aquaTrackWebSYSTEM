<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'availability_status')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('availability_status', 20)->default('available')->after('stock');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'availability_status')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('availability_status'));
        }
    }
};

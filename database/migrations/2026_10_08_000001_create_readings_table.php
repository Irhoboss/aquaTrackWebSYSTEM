<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $t) {
            $t->id();
            $t->string('device_id', 40)->default('esp32-01');
            $t->unsignedSmallInteger('raw');      // Raw 12-bit ADC value mula 0 hanggang 4095.
            $t->float('voltage');                 // Voltage na nabasa sa pin 34.
            $t->float('ph');                      // Kinuwentang pH mula sa sensor reading.
            $t->string('status', 10);             // Classification: ACIDIC, NORMAL, o ALKALINE.
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};

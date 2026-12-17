<?php

use App\Http\Controllers\Api\DeviceApiController;
use Illuminate\Support\Facades\Route;

// Mga endpoint ng ESP32; kailangan ang device token sa Authorization: Bearer header (tingnan ang docs/API.md).
Route::prefix('v1')->middleware(['device', 'throttle:device-readings'])->group(function () {
    Route::post('/readings', [DeviceApiController::class, 'store'])->name('api.readings.store');
    Route::post('/heartbeat', [DeviceApiController::class, 'heartbeat'])->name('api.heartbeat');
});

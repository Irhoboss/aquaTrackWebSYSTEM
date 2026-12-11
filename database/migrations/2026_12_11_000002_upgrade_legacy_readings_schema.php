<?php

use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_TABLE = 'readings_legacy_archive';

    public function up(): void
    {
        if (! Schema::hasTable('readings') || Schema::hasColumn('readings', 'ph_value')) {
            return;
        }

        foreach (['id', 'device_id', 'raw', 'voltage', 'ph', 'status', 'created_at', 'updated_at'] as $column) {
            if (! Schema::hasColumn('readings', $column)) {
                throw new RuntimeException("Cannot migrate legacy readings: missing {$column} column.");
            }
        }
        if (Schema::hasTable(self::LEGACY_TABLE)) {
            throw new RuntimeException('Cannot migrate legacy readings: archive table already exists.');
        }
        if (! Schema::hasTable('devices')) {
            throw new RuntimeException('Cannot migrate legacy readings before the devices table exists.');
        }

        Schema::rename('readings', self::LEGACY_TABLE);
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->decimal('ph_value', 5, 2)->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->unsignedSmallInteger('raw_voltage_mv')->nullable();
            $table->string('sensor_status', 20)->default('ok');
            $table->string('status', 20)->index();
            $table->dateTime('measured_at');
            $table->dateTime('received_at');
            $table->timestamps();
            $table->unique(['device_id', 'measured_at']);
            $table->index('measured_at');
        });

        $devices = [];
        DB::table(self::LEGACY_TABLE)->orderBy('id')->chunkById(500, function ($records) use (&$devices) {
            foreach ($records as $record) {
                $legacyDeviceId = trim((string) $record->device_id);
                if ($legacyDeviceId === '') {
                    $legacyDeviceId = 'legacy-'.$record->id;
                }
                if (strlen($legacyDeviceId) > 40) {
                    $legacyDeviceId = 'legacy-'.substr(hash('sha256', $legacyDeviceId), 0, 32);
                }

                if (! isset($devices[$legacyDeviceId])) {
                    $devices[$legacyDeviceId] = Device::firstOrCreate(
                        ['device_id' => $legacyDeviceId],
                        ['name' => 'Legacy device '.$legacyDeviceId, 'is_active' => false],
                    )->id;
                }

                $ph = is_numeric($record->ph) ? (float) $record->ph : null;
                $legacyStatus = strtoupper(trim((string) $record->status));
                $status = $ph === null ? 'invalid' : match ($legacyStatus) {
                    'ACIDIC', 'LOW' => 'low',
                    'NORMAL' => 'normal',
                    'ALKALINE', 'HIGH' => 'high',
                    default => 'invalid',
                };
                $measuredAt = $record->created_at ?: ($record->updated_at ?: now()->toDateTimeString());
                $timestamp = Carbon::parse($measuredAt);
                while (DB::table('readings')->where('device_id', $devices[$legacyDeviceId])
                    ->where('measured_at', $timestamp->toDateTimeString())->exists()) {
                    $timestamp->addSecond();
                }
                $voltage = is_numeric($record->voltage) ? (int) round((float) $record->voltage * 1000) : null;

                DB::table('readings')->insert([
                    'id' => $record->id,
                    'device_id' => $devices[$legacyDeviceId],
                    'ph_value' => $ph,
                    'temperature' => null,
                    'raw_voltage_mv' => $voltage !== null && $voltage >= 0 && $voltage <= 65535 ? $voltage : null,
                    'sensor_status' => $ph === null ? 'error' : 'ok',
                    'status' => $status,
                    'measured_at' => $timestamp->toDateTimeString(),
                    'received_at' => $record->created_at ?: $timestamp->toDateTimeString(),
                    'created_at' => $record->created_at ?: now()->toDateTimeString(),
                    'updated_at' => $record->updated_at ?: now()->toDateTimeString(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::LEGACY_TABLE) || ! Schema::hasTable('readings')) {
            return;
        }

        $legacyMaxId = (int) (DB::table(self::LEGACY_TABLE)->max('id') ?? 0);
        DB::table('readings')->where('id', '>', $legacyMaxId)->orderBy('id')->chunkById(500, function ($records) {
            foreach ($records as $record) {
                DB::table(self::LEGACY_TABLE)->insert([
                    'id' => $record->id,
                    'device_id' => DB::table('devices')->where('id', $record->device_id)->value('device_id') ?? 'aquatrack-device',
                    'raw' => null,
                    'voltage' => $record->raw_voltage_mv === null ? null : $record->raw_voltage_mv / 1000,
                    'ph' => $record->ph_value,
                    'status' => match ($record->status) {
                        'low' => 'ACIDIC',
                        'normal' => 'NORMAL',
                        'high' => 'ALKALINE',
                        default => 'INVALID',
                    },
                    'created_at' => $record->received_at,
                    'updated_at' => $record->updated_at,
                ]);
            }
        });

        Schema::drop('readings');
        Schema::rename(self::LEGACY_TABLE, 'readings');
    }
};

<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IotApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_heartbeat_accepts_an_active_device_and_updates_last_seen(): void
    {
        $device = Device::create([
            'device_id' => 'IOT-ESP32-001',
            'name' => 'IoT test sensor',
            'is_active' => true,
        ]);
        $token = $device->issueToken();

        $this->postJson('/api/v1/heartbeat', [], [
            'Authorization' => "Bearer {$token}",
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'server_time',
                'reporting_interval_seconds',
            ]);

        $this->assertNotNull($device->fresh()->last_seen_at);
        $this->assertSame('127.0.0.1', $device->fresh()->last_ip);
    }

    public function test_reading_api_rejects_missing_invalid_and_revoked_tokens(): void
    {
        $payload = [
            'device_id' => 'IOT-ESP32-001',
            'ph_value' => 7.2,
            'sensor_status' => 'ok',
        ];

        $this->postJson('/api/v1/readings', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->postJson('/api/v1/readings', $payload, [
            'Authorization' => 'Bearer invalid-token',
        ])
            ->assertUnauthorized();

        $device = Device::create([
            'device_id' => 'IOT-ESP32-001',
            'name' => 'IoT test sensor',
            'is_active' => true,
        ]);
        $token = $device->issueToken();
        $device->update(['is_active' => false]);

        $this->postJson('/api/v1/readings', $payload, [
            'Authorization' => "Bearer {$token}",
        ])
            ->assertUnauthorized();
    }

    public function test_reading_api_enforces_device_id_and_validates_payload(): void
    {
        $device = Device::create([
            'device_id' => 'IOT-ESP32-001',
            'name' => 'IoT test sensor',
            'is_active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$device->issueToken()];

        $this->postJson('/api/v1/readings', [
            'device_id' => 'DIFFERENT-DEVICE',
            'ph_value' => 7.2,
        ], $headers)
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->postJson('/api/v1/readings', [
            'device_id' => 'IOT-ESP32-001',
            'ph_value' => 'not-a-number',
            'temperature' => 151,
            'raw_voltage_mv' => 7000,
            'sensor_status' => 'unknown',
        ], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'ph_value',
                'temperature',
                'raw_voltage_mv',
                'sensor_status',
            ]);

        $this->postJson('/api/v1/readings', [
            'device_id' => 'IOT-ESP32-001',
            'measured_at' => now()->addHour()->toIso8601String(),
        ], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['measured_at']);
    }

    public function test_reading_api_stores_and_deduplicates_a_valid_sample(): void
    {
        $device = Device::create([
            'device_id' => 'IOT-ESP32-001',
            'name' => 'IoT test sensor',
            'is_active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$device->issueToken()];
        $measuredAt = now()->subSeconds(10)->toIso8601String();
        $payload = [
            'device_id' => 'IOT-ESP32-001',
            'ph_value' => 7.12,
            'temperature' => 28.4,
            'measured_at' => $measuredAt,
            'sensor_status' => 'ok',
            'raw_voltage_mv' => 2480,
            'firmware' => '1.2.0-usb',
        ];

        $this->postJson('/api/v1/readings', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'normal')
            ->assertJsonPath('data.ph_value', 7.12);

        $this->postJson('/api/v1/readings', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Duplicate reading ignored.');

        $this->assertDatabaseCount('readings', 1);
        $this->assertDatabaseHas('readings', [
            'device_id' => $device->id,
            'ph_value' => 7.12,
            'temperature' => 28.4,
            'raw_voltage_mv' => 2480,
            'sensor_status' => 'ok',
            'status' => 'normal',
        ]);
        $this->assertSame('1.2.0-usb', $device->fresh()->firmware);
        $this->assertNotNull($device->fresh()->last_seen_at);
    }

    public function test_reading_api_stores_sensor_fault_without_a_safe_ph_value(): void
    {
        $device = Device::create([
            'device_id' => 'IOT-ESP32-FAULT',
            'name' => 'Uncalibrated IoT sensor',
            'is_active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$device->issueToken()];

        $this->postJson('/api/v1/readings', [
            'device_id' => 'IOT-ESP32-FAULT',
            'ph_value' => null,
            'temperature' => null,
            'raw_voltage_mv' => 3560,
            'sensor_status' => 'error',
            'firmware' => '1.2.0-usb',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.status', 'sensor_error')
            ->assertJsonPath('data.ph_value', null);

        $this->assertDatabaseHas('readings', [
            'device_id' => $device->id,
            'ph_value' => null,
            'raw_voltage_mv' => 3560,
            'sensor_status' => 'error',
            'status' => 'sensor_error',
        ]);
    }
}

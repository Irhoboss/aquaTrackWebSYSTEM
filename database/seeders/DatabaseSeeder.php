<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Gumagawa ng unang admin para sa local setup; palitan ang password bago i-deploy.
        $password = env('AQUATRACK_ADMIN_PASSWORD', 'admin123');
        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Philzen Owner',
            'email' => env('AQUATRACK_ADMIN_EMAIL', 'admin@aquatrack.test'),
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
            'password' => $password,
        ]);

        // Mga local staff at driver account na may limitadong access.
        User::firstOrCreate(['username' => 'staff'], [
            'name' => 'AquaTrack Staff',
            'email' => 'staff@aquatrack.test',
            'role' => 'staff',
            'is_active' => true,
            'must_change_password' => false,
            'password' => env('AQUATRACK_STAFF_PASSWORD', 'Staff!2026'),
        ]);
        User::firstOrCreate(['username' => 'driver'], [
            'name' => 'AquaTrack Driver',
            'email' => 'driver@aquatrack.test',
            'role' => 'driver',
            'is_active' => true,
            'must_change_password' => false,
            'password' => env('AQUATRACK_DRIVER_PASSWORD', 'Driver!2026'),
        ]);

        // Paunang products na lalabas sa customer storefront.
        foreach ([
            [
                'name' => 'Purified Water Refill (5 Gallons)',
                'description' => 'Purified water refill for your reusable 5-gallon jug.',
                'price' => 35,
                'stock' => 25,
                'unit' => '5-gallon jug',
            ],
            [
                'name' => 'Alkaline Water Refill (5 Gallons)',
                'description' => 'Alkaline water refill for your reusable 5-gallon jug.',
                'price' => 45,
                'stock' => 20,
                'unit' => '5-gallon jug',
            ],
            [
                'name' => 'Reusable Water Jug',
                'description' => 'Reusable 5-gallon jug for your water refills. Sold as an empty container.',
                'price' => 250,
                'stock' => 10,
                'unit' => 'jug',
            ],
        ] as $product) {
            Product::firstOrCreate(['name' => $product['name']], $product + ['is_active' => true]);
        }

        // Unang ESP32 device; isang beses lang ipapakita ang token, pero puwedeng gumawa ulit sa Settings > Devices.
        if (!Device::where('device_id', 'AQUATRACK-ESP32-001')->exists()) {
            $device = Device::create(['device_id' => 'AQUATRACK-ESP32-001', 'name' => 'Main Station Sensor', 'location' => 'Refilling station']);
            $token = $device->issueToken();
            $this->command?->warn("ESP32 device token (copy it into firmware/aquatrack_esp32.ino now): {$token}");
        }

        $this->command?->info('Login -> admin: admin | staff: staff | driver: driver. Staff/driver passwords are set by AQUATRACK_STAFF_PASSWORD and AQUATRACK_DRIVER_PASSWORD (local defaults: Staff!2026 / Driver!2026).');
    }
}

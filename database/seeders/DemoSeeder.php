<?php

namespace Database\Seeders;

use App\Models\Container;
use App\Models\Device;
use App\Models\Product;
use App\Models\Reading;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PhClassifier;
use Illuminate\Database\Seeder;

/** Optional na demo records: patakbuhin ang command sa ibaba; burahin ang demo data bago gumamit ng totoong records. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        User::firstOrCreate(['username' => 'manager'], ['name' => 'Demo Manager', 'email' => 'manager@aquatrack.test', 'role' => 'manager', 'password' => 'Manager!2026', 'must_change_password' => true]);
        User::firstOrCreate(['username' => 'staff'], ['name' => 'Demo Staff', 'email' => 'staff@aquatrack.test', 'role' => 'staff', 'password' => 'Staff!2026', 'must_change_password' => true]);

        // Naglalagay ng sample storefront data para may makita sa customer, driver, at admin pages sa demo.
        foreach ([
            ['Purified Water Refill', 'Fresh purified water for your 5-gallon container.', 35.00, 48, 'refill'],
            ['5-Gallon Delivery', 'Sealed purified water delivered to your address.', 55.00, 32, 'gallon'],
            ['Slim Gallon Container', 'Durable empty container for regular water refills.', 180.00, 12, 'container'],
        ] as [$name, $description, $price, $stock, $unit]) {
            Product::firstOrCreate(['name' => $name], compact('description', 'price', 'stock', 'unit') + ['is_active' => true]);
        }
        Supplier::firstOrCreate(['name' => 'Demo Water Supplies Co.'], ['contact_person' => 'Juan Dela Cruz', 'phone' => '09171234567', 'email' => 'sales@example.com', 'address' => 'Nasugbu, Batangas', 'supplied_items' => 'Filters, caps, sanitizer']);

        foreach ([['GAL-001', 'Slim gallon', 5, 'available'], ['GAL-002', 'Round gallon', 5, 'in_use'], ['GAL-003', 'Slim gallon', 5, 'in_use']] as $i => [$code, $type, $cap, $st]) {
            Container::firstOrCreate(['code' => $code], [
                'type' => $type, 'capacity_liters' => 18.9, 'date_acquired' => now()->subMonths(6)->toDateString(), 'status' => $st,
                'inspection_frequency_days' => 30, 'next_inspection_date' => now()->addDays($i === 2 ? -3 : 10 + $i)->toDateString(),
                'replacement_due_date' => now()->addMonths(6)->toDateString(),
            ]);
        }

        $device = Device::first();
        if ($device && !Reading::exists()) {
            $t = now()->subHours(24)->startOfMinute();
            for ($i = 0; $i < 288; $i++) { // every 5 minutes for 24h
                $ph = round(7.2 + sin($i / 20) * 0.5 + (mt_rand(-10, 10) / 100) + ($i > 250 && $i < 262 ? 1.6 : 0), 2);
                Reading::create([
                    'device_id' => $device->id, 'ph_value' => $ph, 'sensor_status' => 'ok',
                    'status' => PhClassifier::classify($ph), 'measured_at' => $t->copy()->addMinutes($i * 5), 'received_at' => $t->copy()->addMinutes($i * 5),
                ]);
            }
        }
    }
}

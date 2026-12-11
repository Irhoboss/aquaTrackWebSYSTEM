<?php

namespace Database\Seeders;

use App\Models\Container;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $temporaryPassword = Str::random(32);
        $customer = User::firstOrCreate(['username' => 'aqua-test-customer'], [
            'name' => 'AquaTrack Test Customer',
            'email' => 'aqua-test-customer@aquatrack.test',
            'phone' => '0900 000 0000',
            'role' => 'customer',
            'is_active' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
            'password' => $temporaryPassword,
        ]);

        if ($customer->wasRecentlyCreated) {
            $this->command?->warn("Test customer login: aqua-test-customer / {$temporaryPassword}");
        }

        $staffId = User::query()->where('role', 'staff')->where('is_active', true)->value('id');
        Container::firstOrCreate(['code' => 'TEST-JUG-001'], [
            'type' => 'Slim gallon test container',
            'capacity_liters' => 18.9,
            'date_acquired' => today()->subMonths(3)->toDateString(),
            'status' => 'available',
            'condition' => 'good',
            'last_inspection_date' => today()->subDays(30)->toDateString(),
            'next_inspection_date' => today()->addDays(30)->toDateString(),
            'inspection_frequency_days' => 60,
            'replacement_due_date' => today()->addMonths(18)->toDateString(),
            'notes' => 'Sample record for testing container inspections and status; no IoT data.',
            'assigned_to' => $staffId,
        ]);

        $product = Product::firstOrCreate(['name' => 'AquaTrack Test Water Refill'], [
            'description' => 'Sample refill for checking checkout, order status, and receipt flows.',
            'price' => 35,
            'stock' => 20,
            'unit' => '5-gallon jug',
            'is_active' => true,
        ]);

        DB::transaction(function () use ($customer, $product): void {
            $orderNumber = 'AT-TEST-ORDER-001';
            if (Order::query()->where('order_number', $orderNumber)->lockForUpdate()->exists()) {
                return;
            }

            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $quantity = 2;
            if ($lockedProduct->stock < $quantity) {
                throw new \RuntimeException('The test refill needs at least two units in stock before creating the sample order.');
            }

            $subtotal = (float) $lockedProduct->price * $quantity;
            $deliveryFee = (float) Setting::get('delivery_fee', 0);
            $order = Order::create([
                'user_id' => $customer->id,
                'order_number' => $orderNumber,
                'delivery_token' => Str::random(48),
                'status' => 'pending',
                'total' => $subtotal + $deliveryFee,
                'delivery_fee' => $deliveryFee,
                'customer_name' => $customer->name,
                'phone' => $customer->phone,
                'delivery_address' => '123 Sample Street, Test Barangay, Test City',
                'note' => 'Sample order for user testing.',
            ]);
            $order->items()->create([
                'product_id' => $lockedProduct->id,
                'product_name' => $lockedProduct->name,
                'quantity' => $quantity,
                'unit_price' => $lockedProduct->price,
                'subtotal' => $subtotal,
            ]);
            $lockedProduct->decrement('stock', $quantity);
        });

        $this->command?->info('Sample container TEST-JUG-001 and order AT-TEST-ORDER-001 are ready. No IoT readings were created.');
    }
}

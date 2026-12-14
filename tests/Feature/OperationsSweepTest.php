<?php

namespace Tests\Feature;

use App\Models\Container;
use App\Models\Device;
use App\Models\Product;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationsSweepTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cart_and_profile_operations_persist_the_expected_changes(): void
    {
        $customer = $this->makeUser('customer');
        $product = Product::create([
            'name' => 'Operations sweep jug',
            'price' => 45,
            'stock' => 5,
            'unit' => 'jug',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('cart_added.name', $product->name);
        $this->assertSame(2, $customer->cartItems()->where('product_id', $product->id)->value('quantity'));

        $this->patch(route('cart.update', $product), ['quantity' => 3])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(3, $customer->cartItems()->where('product_id', $product->id)->value('quantity'));

        $this->delete(route('cart.remove', $product))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('customer_cart_items', ['user_id' => $customer->id, 'product_id' => $product->id]);
        $this->assertSame(5, $product->fresh()->stock);

        $this->put(route('profile.update'), [
            'name' => 'Updated Sweep Customer',
            'username' => $customer->username,
            'email' => $customer->email,
            'phone' => '+639171234567',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Updated Sweep Customer', $customer->fresh()->name);
        $this->assertSame('+639171234567', $customer->fresh()->phone);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $customer->id,
            'action' => 'profile.updated',
        ]);

        $this->put(route('profile.delivery-address.update'), [
            'default_delivery_address' => 'Blk 12 Lot 4, Golden Hills Subd., Brgy. San Jose',
            'default_delivery_notes' => 'Leave at the front gate',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('Leave at the front gate', $customer->fresh()->default_delivery_notes);
        $this->get(route('profile.show'))->assertOk()->assertSee('Golden Hills Subd.')->assertSee('Order &amp; Gallon Summary', false);

        Storage::fake('public');
        Storage::disk('public')->put('avatars/sweep.png', 'fake image content');
        $customer->update(['avatar' => 'avatars/sweep.png']);

        $this->delete(route('profile.avatar.remove'))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($customer->fresh()->avatar);
        Storage::disk('public')->assertMissing('avatars/sweep.png');
    }

    public function test_admin_settings_devices_and_user_operations_persist_expected_changes(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $this->put(route('settings.update'), [
            'station_name' => 'Operations Sweep Station',
            'station_address' => 'Test address',
            'station_contact' => '09170000000',
            'legal_operator_name' => 'Sweep Operator',
            'privacy_contact_email' => 'privacy@example.test',
            'delivery_fee' => '15.00',
            'ph_min' => 6.5,
            'ph_max' => 8.5,
            'reporting_interval_seconds' => 60,
            'offline_minutes' => 15,
            'default_min_stock' => 2,
            'default_inspection_days' => 30,
            'default_replacement_months' => 12,
            'password_min_length' => 8,
            'registration_enabled' => '1',
            'notify_ph_alerts' => '1',
            'notify_container_alerts' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Operations Sweep Station', Setting::get('station_name'));
        $this->assertSame('15.00', (string) Setting::get('delivery_fee'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);

        $this->post(route('devices.store'), [
            'device_id' => 'SWEEP-DEVICE-01',
            'name' => 'Sweep sensor',
            'location' => 'Test station',
        ])->assertRedirect()->assertSessionHas('success');

        $device = Device::where('device_id', 'SWEEP-DEVICE-01')->firstOrFail();
        $firstToken = session('new_token.token');
        $this->assertNotEmpty($firstToken);
        $this->assertNotSame($firstToken, $device->token_hash);
        $firstHash = $device->token_hash;

        $this->post(route('devices.toggle', $device))->assertRedirect()->assertSessionHas('success');
        $this->assertFalse($device->fresh()->is_active);

        $this->post(route('devices.regenerate', $device))->assertRedirect()->assertSessionHas('success');
        $device->refresh();
        $this->assertNotSame($firstHash, $device->token_hash);
        $this->assertNotEmpty(session('new_token.token'));

        $this->post(route('users.store'), [
            'name' => 'Sweep Driver',
            'username' => 'sweep-driver',
            'email' => 'sweep-driver@example.test',
            'role' => 'driver',
        ])->assertRedirect();

        $driver = User::where('username', 'sweep-driver')->firstOrFail();
        $this->assertTrue($driver->must_change_password);
        $this->assertNotEmpty(session('temp_password'));
        $this->assertNotSame(session('temp_password'), $driver->password);

        $this->put(route('users.update', $driver), [
            'name' => $driver->name,
            'username' => $driver->username,
            'email' => $driver->email,
            'role' => 'driver',
            'is_active' => '1',
            'duty_status' => 'on_duty',
            'vehicle_info' => 'Tricycle (ABC 1234)',
            'vehicle_route' => 'Brgy. Looc & San Jose',
            'vehicle_capacity_gallons' => 25,
        ])->assertRedirect(route('users.show', $driver));
        $this->assertSame('on_duty', $driver->fresh()->duty_status);
        $this->assertSame('Tricycle (ABC 1234)', $driver->fresh()->vehicle_info);
        $this->assertSame(25, $driver->fresh()->vehicle_capacity_gallons);
        $driver->refresh();
        $this->actingAs($driver)->get(route('profile.show'))->assertOk()->assertSee('Duty &amp; Vehicle Info', false)->assertSee('Tricycle (ABC 1234)');
        $this->put(route('profile.duty.update'), ['duty_status' => 'off_duty'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('off_duty', $driver->fresh()->duty_status);
        $this->actingAs($admin);

        $this->put(route('users.update', $driver), [
            'name' => 'Inactive Sweep Driver',
            'username' => $driver->username,
            'email' => $driver->email,
            'role' => 'driver',
            'is_active' => '0',
        ])->assertRedirect(route('users.show', $driver))->assertSessionHas('success');

        $this->assertFalse($driver->fresh()->is_active);
        $this->post(route('users.reset', $driver))->assertRedirect()->assertSessionHas('temp_password');
        $this->assertTrue($driver->fresh()->must_change_password);
        $this->assertTrue(Hash::check(session('temp_password'), $driver->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['subject_type' => 'User', 'action' => 'user.password_reset']);
    }

    public function test_admin_container_edits_and_customer_read_all_notifications_are_persisted(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        $this->actingAs($admin)->post(route('containers.store'), [
            'code' => 'SWEEP-JUG-01',
            'type' => '20L jug',
            'capacity_liters' => 20,
            'status' => 'available',
            'condition' => 'good',
            'inspection_frequency_days' => 30,
        ])->assertRedirect()->assertSessionHas('success');

        $container = Container::where('code', 'SWEEP-JUG-01')->firstOrFail();
        $initialNextInspection = $container->next_inspection_date;
        $this->put(route('containers.update', $container), [
            'code' => $container->code,
            'type' => '19L jug',
            'capacity_liters' => 19,
            'status' => 'in_use',
            'condition' => 'good',
            'inspection_frequency_days' => 45,
            'notes' => 'Edited during isolated sweep',
        ])->assertRedirect(route('containers.show', $container))->assertSessionHas('success');

        $container->refresh();
        $this->assertSame('19L jug', $container->type);
        $this->assertSame('in_use', $container->status);
        $this->assertSame(45, $container->inspection_frequency_days);
        $this->assertEquals($initialNextInspection, $container->next_inspection_date);

        $first = UserNotification::create(['user_id' => $customer->id, 'title' => 'Sweep notice one']);
        $second = UserNotification::create(['user_id' => $customer->id, 'title' => 'Sweep notice two']);
        $this->actingAs($customer)->post(route('notifications.readall'))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
    }

    private function makeUser(string $role): User
    {
        static $sequence = 0;
        $sequence++;

        return User::create([
            'name' => ucfirst($role).' Sweep '.$sequence,
            'username' => $role.'-sweep-'.$sequence,
            'email' => $role.'-sweep-'.$sequence.'@example.test',
            'role' => $role,
            'is_active' => true,
            'must_change_password' => false,
            'password' => 'SweepPass2026!',
        ]);
    }
}

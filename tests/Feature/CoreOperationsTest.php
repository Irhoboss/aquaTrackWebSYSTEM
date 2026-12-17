<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Alert;
use App\Models\Container;
use App\Models\Device;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reading;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ReportService;
use App\Support\Fmt;
use App\Support\Setting;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_main_admin_pages_render(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        foreach ([
            '/dashboard', '/alerts', '/audit', '/attendance',
            '/monitoring', '/monitoring/live', '/readings', '/readings/print', '/reports', '/settings',
            '/users', '/containers', '/orders/manage', '/notifications', '/support-chat', '/profile',
        ] as $path) {
            $this->get($path)->assertSuccessful();
        }
        $this->get('/dashboard')->assertSee('Latest pH reading')->assertSee('data-tilt-card', false);
        $this->get('/orders/manage')->assertSee('orders-inspo-head', false)->assertSee('orders-filters', false);
        $this->get('/profile')->assertSee('Station info')->assertSee('Station overview');
        $this->get('/settings')->assertSee('settings-page', false);
        $this->get('/')->assertRedirect(route('dashboard'));

        $this->get('/containers-export')->assertOk();
        $this->get('/readings/export')->assertOk();
    }

    public function test_customer_can_register_and_complete_order_lifecycle(): void
    {
        Mail::fake();
        Setting::set('registration_enabled', 1);
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Aqua Customer', 'username' => 'aquacustomer', 'email' => 'customer@example.test',
            'password' => 'FreshPass2026', 'password_confirmation' => 'FreshPass2026',
            'legal_accepted' => '1',
        ])->assertRedirect(route('register.verify', ['email' => 'customer@example.test']));

        $code = '';
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $this->post(route('register.verify.submit'), [
            'email' => 'customer@example.test',
            'code' => $code,
        ])->assertRedirect('/login');

        $customer = User::where('username', 'aquacustomer')->firstOrFail();
        $admin = $this->makeUser('admin');
        $staff = $this->makeUser('staff');

        $product = Product::create(['name' => 'Test water jug', 'price' => 45, 'stock' => 5, 'unit' => 'jug', 'is_active' => true]);
        $this->actingAs($customer)->get('/shop')->assertOk();
        $this->post("/cart/{$product->id}", ['quantity' => 2])->assertRedirect();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertOk();
        $this->post('/checkout', [
            'customer_name' => $customer->name, 'phone' => '09171234567', 'delivery_address' => 'Test address',
            'delivery_fee_quote' => number_format((float) Setting::get('delivery_fee', 0), 2, '.', ''),
            'pricing_acknowledged' => '1', 'items' => [$product->id],
        ])->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(1, $order->items->count());
        $this->assertDatabaseHas('user_notifications', ['user_id' => $customer->id, 'title' => 'Order received']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $admin->id, 'title' => 'New order received']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $staff->id, 'title' => 'New order received']);
        $this->get('/my-orders')->assertOk()
            ->assertSee('customer-order-cards', false)
            ->assertSee('customer-order-card', false)
            ->assertSee('Details')
            ->assertSee('Receipt');
        $this->get("/my-orders/{$order->id}")->assertOk();

        $driver = $this->makeUser('driver');
        $this->actingAs($admin);
        $this->patch("/orders/manage/{$order->id}/rider", ['driver_id' => $driver->id])->assertRedirect();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $driver->id, 'title' => 'Delivery assigned']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $customer->id, 'title' => 'Rider assigned']);
        $this->patch("/orders/manage/{$order->id}/rider", ['driver_id' => $driver->id])->assertRedirect();
        $this->assertSame(1, UserNotification::where('user_id', $driver->id)->where('title', 'Delivery assigned')->count());
        foreach (['processing', 'refilling', 'out_for_delivery'] as $status) {
            $this->patch("/orders/manage/{$order->id}/status", ['status' => $status])->assertRedirect();
        }
        $this->assertDatabaseHas('user_notifications', ['user_id' => $customer->id, 'title' => 'Order update: Processing']);
        $this->assertSame('out_for_delivery', $order->fresh()->status);
        $this->assertSame(80, $order->fresh()->progress_percent);

        $this->actingAs($driver)->get('/driver')->assertOk();
        $this->get('/driver/scan')->assertOk();
        $this->post('/driver/scan/order', ['token' => $order->delivery_token, 'status' => 'delivery_failed'])->assertRedirect();
        $this->assertSame('delivery_failed', $order->fresh()->status);
        $this->post('/driver/scan/order', ['token' => $order->delivery_token, 'status' => 'out_for_delivery'])->assertRedirect();
        $this->post('/driver/scan/order', ['token' => $order->delivery_token, 'status' => 'delivered'])->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame($driver->id, $order->fresh()->delivered_by);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $customer->id, 'title' => 'Order update: Delivered']);
        $this->actingAs($customer)->get('/notifications')->assertOk()->assertSee('Order received')->assertSee('Rider assigned');

        $this->actingAs($customer)->post("/cart/{$product->id}", ['quantity' => 1])->assertRedirect();
        $this->post('/checkout', [
            'customer_name' => $customer->name, 'phone' => '09171234567', 'delivery_address' => 'Test address',
            'delivery_fee_quote' => number_format((float) Setting::get('delivery_fee', 0), 2, '.', ''),
            'pricing_acknowledged' => '1', 'items' => [$product->id],
        ])->assertRedirect();
        $cancelledOrder = Order::latest('id')->firstOrFail();
        $this->assertSame(2, $product->fresh()->stock);
        $this->actingAs($admin)->patch("/orders/manage/{$cancelledOrder->id}/status", ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_order_progression_and_customer_e_receipt_are_authorized(): void
    {
        $customer = $this->makeUser('customer');
        $product = Product::create(['name' => 'Receipt water jug', 'price' => 45, 'stock' => 1, 'unit' => 'jug', 'is_active' => true]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'AT-TEST-RECEIPT',
            'delivery_token' => 'receipt-test-token-unique',
            'status' => 'pending',
            'total' => 45,
            'delivery_fee' => 0,
            'customer_name' => $customer->name,
            'phone' => '09171234567',
            'delivery_address' => 'Test address',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 45,
            'subtotal' => 45,
        ]);
        $pastOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'AT-TEST-PAST-ORDER',
            'delivery_token' => 'past-order-test-token-unique',
            'status' => 'delivered',
            'total' => 135,
            'delivery_fee' => 0,
            'customer_name' => $customer->name,
            'phone' => '09171234567',
            'delivery_address' => 'Test address',
            'delivered_at' => now(),
        ]);
        $pastOrder->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 3,
            'unit_price' => 45,
            'subtotal' => 135,
        ]);

        $this->actingAs($customer)->get("/my-orders/{$order->id}/receipt")->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('data-order-number="'.$order->order_number.'"', false)
            ->assertSee('Print / Save as PDF')
            ->assertSee('Proof of order for claiming');
        $this->actingAs($this->makeUser('customer'))->get("/my-orders/{$order->id}/receipt")->assertNotFound();

        $staff = $this->makeUser('staff');
        $driver = $this->makeUser('driver');
        $this->actingAs($staff)->patch("/orders/manage/{$order->id}/rider", ['driver_id' => $driver->id])->assertRedirect();
        $manager = $this->makeUser('manager');
        $this->actingAs($manager)->patch("/orders/manage/{$order->id}/rider", ['driver_id' => $driver->id])->assertForbidden();
        $this->actingAs($staff)->get("/orders/manage/{$order->id}/receipt")->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Receipt water jug')
            ->assertDontSee('orderReceiptQr')
            ->assertDontSee('data-order-number', false)
            ->assertDontSee('09171234567')
            ->assertDontSee('Test address');
        $this->actingAs($staff)->get('/orders/manage')->assertOk()
            ->assertSee('Order received')->assertSee('Processing')
            ->assertSee($driver->name)->assertSee('Save rider');
        $this->actingAs($staff)->patch("/orders/manage/{$order->id}/status", ['status' => 'refilling'])
            ->assertSessionHasErrors('status');
        $this->patch("/orders/manage/{$order->id}/status", ['status' => 'processing'])->assertRedirect();
        $this->assertSame(25, $order->fresh()->progress_percent);

        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $this->patch("/orders/manage/{$order->id}/status", ['status' => 'refilling'])->assertRedirect();
        $this->assertSame(55, $order->fresh()->progress_percent);
        $this->actingAs($staff)->patch("/orders/manage/{$order->id}/rider", ['driver_id' => null])->assertRedirect();
        $this->actingAs($admin)->patch("/orders/manage/{$order->id}/status", ['status' => 'out_for_delivery'])->assertSessionHasErrors('status');
        $this->patch("/orders/manage/{$order->id}/rider", ['driver_id' => $driver->id])->assertRedirect();
        $this->patch("/orders/manage/{$order->id}/status", ['status' => 'out_for_delivery'])->assertRedirect();
        $this->assertSame(80, $order->fresh()->progress_percent);

        $otherDriver = $this->makeUser('driver');
        $this->actingAs($otherDriver)->get('/driver')->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->isEmpty());
        $this->actingAs($otherDriver)->get("/driver/orders/{$order->id}/receipt")->assertNotFound();
        $this->post('/driver/scan/order', ['token' => $order->delivery_token, 'status' => 'delivery_failed'])->assertSessionHasErrors('token');
        $this->actingAs($driver);
        $this->actingAs($driver)->get("/driver/orders/{$order->id}/receipt")->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('orderReceiptQr')
            ->assertDontSee('09171234567')
            ->assertDontSee('Test address');
        $this->actingAs($customer)->get("/my-orders/{$order->id}")
            ->assertOk()->assertSee('On the way')->assertSee('80%')
            ->assertSee('aria-current="step"', false)
            ->assertSee('Illustrative · not live GPS')
            ->assertSee('does not show the rider’s actual location')
            ->assertSee('Rider &amp; vehicle updates', false)
            ->assertSee('Order history &amp; station info', false)
            ->assertSee($driver->name)
            ->assertSee('Past orders')
            ->assertSee('Refills this month')
            ->assertDontSee('ETA / distance')
            ->assertDontSee('Unavailable without live GPS')
            ->assertDontSee('Next scheduled refill')
            ->assertDontSee('This order has no live rider location or vehicle tracking.')
            ->assertDontSee('Rewards')
            ->assertViewHas('orderHistory', fn ($history) => $history['pastOrders'] === 1 && (int) $history['refillsThisMonth'] === 3);

        $this->actingAs($driver)->get('/driver')->assertOk()->assertSee('order='.$order->order_number, false);
        $this->get('/driver/scan?order='.$order->order_number)->assertOk()
            ->assertSee('driverQrReader')
            ->assertSee('Scan the receipt QR');
        $this->post('/driver/scan/order', [
            'token' => $order->delivery_token,
            'status' => 'delivered',
        ])->assertRedirect();
        $this->assertSame(100, $order->fresh()->progress_percent);
    }

    public function test_supplier_module_routes_and_navigation_are_removed(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertDontSee('Suppliers');
        $this->get('/suppliers')->assertNotFound();
    }

    public function test_ph_report_includes_range_metrics_and_multiple_charts(): void
    {
        $device = Device::create(['device_id' => 'REPORT-ESP32', 'name' => 'Report sensor']);
        $date = now(Fmt::tz())->toDateString();
        Reading::create([
            'device_id' => $device->id,
            'ph_value' => 7.1,
            'status' => 'normal',
            'sensor_status' => 'ok',
            'measured_at' => now(Fmt::tz())->startOfDay()->addHours(10),
            'received_at' => now(),
        ]);
        Reading::create([
            'device_id' => $device->id,
            'ph_value' => 5.8,
            'status' => 'low',
            'sensor_status' => 'ok',
            'measured_at' => now(Fmt::tz())->startOfDay()->addHours(11),
            'received_at' => now(),
        ]);

        $report = ReportService::build('ph_summary', $date, $date, 'day');

        $this->assertSame(2, $report['summary']['Readings']);
        $this->assertSame(1, $report['summary']['In range']);
        $this->assertSame(1, $report['summary']['Out of range']);
        $this->assertSame('50%', $report['summary']['In-range rate']);
        $this->assertCount(2, $report['charts']);
        $this->assertSame([1], $report['charts'][1]['datasets'][0]['values']);
        $this->assertSame([1], $report['charts'][1]['datasets'][1]['values']);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('reports.index', ['type' => 'ph_summary', 'from' => $date, 'to' => $date]))
            ->assertOk()
            ->assertSee('Average, minimum, and maximum pH')
            ->assertSee('In-range vs out-of-range readings')
            ->assertSee('reportChart0', false)
            ->assertSee('reportChart1', false);

        $this->get(route('reports.index', ['type' => 'ph_summary', 'from' => $date, 'to' => $date, 'fragment' => 1]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private')
            ->assertSee('reportChart0', false)
            ->assertSee('In-range vs out-of-range readings');
    }

    public function test_container_inspection_and_driver_container_status_flow(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/containers/create')->assertOk();
        $this->post('/containers', [
            'code' => 'JUG-TEST-01', 'type' => '20L jug', 'status' => 'available', 'condition' => 'good',
            'inspection_frequency_days' => 30,
        ])->assertRedirect();
        $container = Container::where('code', 'JUG-TEST-01')->firstOrFail();
        $this->get("/containers/{$container->id}")->assertOk();
        $this->post("/containers/{$container->id}/inspections", [
            'inspected_at' => today()->toDateString(), 'result' => 'pass', 'condition' => 'good',
        ])->assertRedirect();
        $this->assertDatabaseHas('container_inspections', ['container_id' => $container->id, 'result' => 'pass']);

        $this->post("/containers/{$container->id}/inspections", [
            'inspected_at' => today()->toDateString(), 'result' => 'fail', 'condition' => 'damaged',
            'corrective_action' => 'Repair the seal',
        ])->assertRedirect();
        $this->assertSame('under_maintenance', $container->fresh()->status);

        $driver = $this->makeUser('driver');
        $this->actingAs($driver)->get('/driver/scan?type=container&code=JUG-TEST-01')->assertOk();
        $this->post('/driver/scan/container', ['code' => 'JUG-TEST-01', 'status' => 'in_use'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->post("/containers/{$container->id}/maintenance", [
            'type' => 'repair', 'performed_at' => today()->toDateString(), 'description' => 'Seal repaired', 'cost' => 25,
        ])->assertRedirect();
        $this->assertSame('available', $container->fresh()->status);
        $this->actingAs($driver)->post('/driver/scan/container', ['code' => 'JUG-TEST-01', 'status' => 'in_use'])->assertRedirect();
        $this->assertSame('in_use', $container->fresh()->status);
    }

    public function test_sensor_api_auth_ingestion_duplicate_and_settings_update(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $this->put('/settings', [
            'station_name' => 'Test station', 'station_address' => '', 'station_contact' => '',
            'ph_min' => 6.5, 'ph_max' => 8.5, 'reporting_interval_seconds' => 60, 'offline_minutes' => 15,
            'default_min_stock' => 2, 'default_inspection_days' => 30, 'default_replacement_months' => 12,
            'password_min_length' => 8,
        ])->assertRedirect();

        $device = Device::create(['device_id' => 'TEST-ESP32', 'name' => 'Test sensor', 'is_active' => true]);
        $token = $device->issueToken();
        $this->postJson('/api/v1/heartbeat', [], ['Authorization' => "Bearer {$token}"])->assertOk();
        $payload = ['device_id' => 'TEST-ESP32', 'ph_value' => 7.2, 'raw_voltage_mv' => 1500, 'measured_at' => now()->toIso8601String()];
        $this->postJson('/api/v1/readings', $payload, ['Authorization' => "Bearer {$token}"])->assertCreated();
        $this->postJson('/api/v1/readings', $payload, ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->assertDatabaseCount('readings', 1);
        $this->postJson('/api/v1/heartbeat', [], ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
        $this->post("/settings/devices/{$device->id}/regenerate")->assertRedirect();
        $newToken = session('new_token.token');
        $this->postJson('/api/v1/heartbeat', [], ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
        $this->postJson('/api/v1/heartbeat', [], ['Authorization' => "Bearer {$newToken}"])->assertOk();
        $this->post("/settings/devices/{$device->id}/toggle")->assertRedirect();
        $this->postJson('/api/v1/heartbeat', [], ['Authorization' => "Bearer {$newToken}"])->assertUnauthorized();
        $this->actingAs($admin)->get('/monitoring/live')->assertOk();
    }

    public function test_esp_firmware_fault_payload_is_stored_without_a_safe_ph_value(): void
    {
        $device = Device::create(['device_id' => 'ESP-FAULT', 'name' => 'Uncalibrated ESP']);
        $headers = ['Authorization' => 'Bearer '.$device->issueToken()];
        $payload = [
            'device_id' => 'ESP-FAULT', 'ph_value' => null, 'temperature' => null,
            'raw_voltage_mv' => 2500, 'sensor_status' => 'error', 'firmware' => '1.1.0',
        ];

        $this->postJson('/api/v1/readings', array_replace($payload, ['device_id' => 'OTHER-ESP']), $headers)
            ->assertForbidden();
        $this->assertDatabaseCount('readings', 0);
        // Kapag wala pang oras mula NTP, oras ng backend ang ginagamit gaya ng ginagawa ng firmware.
        $this->postJson('/api/v1/readings', $payload, $headers)->assertCreated()
            ->assertJsonPath('data.status', 'sensor_error')->assertJsonPath('data.ph_value', null);
        $this->assertDatabaseHas('readings', [
            'device_id' => $device->id, 'ph_value' => null,
            'raw_voltage_mv' => 2500, 'sensor_status' => 'error', 'status' => 'sensor_error',
        ]);
        $this->assertSame('1.1.0', $device->fresh()->firmware);
        $this->assertNotNull($device->fresh()->last_seen_at);

        // Dapat makita pa rin ang fault report kahit hindi ito maisama sa pH chart.
        $this->actingAs($this->makeUser('admin'))->getJson('/monitoring/live')
            ->assertOk()
            ->assertJsonPath('latest.ph', '—')
            ->assertJsonPath('latest.voltage', 2500)
            ->assertJsonPath('recent.0.voltage', 2500)
            ->assertJsonPath('stats.count', 0)
            ->assertJsonCount(0, 'chart.values');
    }

    public function test_live_monitoring_preserves_two_second_reports_and_bounds_chart_history(): void
    {
        $device = Device::create(['device_id' => 'ESP-LIVE', 'name' => 'Live sensor']);
        $base = now()->startOfMinute()->subMinutes(20);
        $reports = [];
        for ($i = 0; $i < 605; $i++) {
            $reports[] = [
                'device_id' => $device->id, 'ph_value' => 7.12,
                'raw_voltage_mv' => 3700 + $i % 10, 'sensor_status' => 'ok', 'status' => 'normal',
                'measured_at' => $base->copy()->addSeconds($i * 2), 'received_at' => now(),
            ];
        }
        Reading::insert($reports);
        $this->actingAs($this->makeUser('admin'));
        $response = $this->getJson('/monitoring/live?range=1h')->assertOk()
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private')
            ->assertJsonPath('stats.count', 605)
            ->assertJsonPath('latest.measured_at', $base->copy()->addSeconds(1208)->toIso8601String())
            ->assertJsonPath('latest.voltage', 3704);
        $points = $response->json('chart.values');
        $this->assertLessThanOrEqual(301, count($points));
        $this->assertGreaterThan(100, count($points));
        $labels = $response->json('chart.labels');
        $this->assertSame($base->copy()->addSeconds(1208)->timezone(Fmt::tz())->format('H:i:s'), end($labels));
        $recent = $response->json('recent');
        $this->assertEquals(2, Carbon::parse($recent[1]['measured_at'])
            ->diffInSeconds(Carbon::parse($recent[0]['measured_at'])));
    }

    public function test_role_boundaries_alerts_notifications_and_support_chat(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');
        $driver = $this->makeUser('driver');
        $staff = $this->makeUser('staff');

        $this->actingAs($customer)->get('/shop')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('store.index'));
        $this->get('/support-chat')->assertOk();
        $this->post('/support-chat', ['body' => 'Please help with my order.'])->assertRedirect();
        $this->assertDatabaseHas('support_messages', ['user_id' => $customer->id, 'is_staff_reply' => false]);
        $this->get('/support-chat/updates')->assertOk()->assertJsonCount(1);

        $this->get('/support-chat?direct=1')->assertOk()
            ->assertSee($admin->name)
            ->assertSee($staff->name)
            ->assertSee($driver->name);
        $this->get("/support-chat?dm=1&direct=1&contact={$driver->id}")
            ->assertOk()->assertSee('Delivery Rider');
        $this->post("/support-chat?dm=1&direct=1&contact={$driver->id}", ['body' => 'Please call before delivery.'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_messages', [
            'user_id' => $driver->id, 'sender_id' => $customer->id,
            'body' => 'Please call before delivery.', 'is_staff_reply' => false,
        ]);
        foreach ([$admin, $staff] as $contact) {
            $body = "Customer message for {$contact->role}.";
            $this->post("/support-chat?dm=1&direct=1&contact={$contact->id}", ['body' => $body])
                ->assertRedirect();
            $this->assertDatabaseHas('support_messages', [
                'user_id' => $contact->id, 'sender_id' => $customer->id,
                'body' => $body, 'is_staff_reply' => false,
            ]);
        }
        $otherCustomer = $this->makeUser('customer');
        $this->get("/support-chat?dm=1&direct=1&contact={$otherCustomer->id}")
            ->assertRedirect(route('support-chat.index', ['direct' => 1]));
        $this->post("/support-chat?dm=1&direct=1&contact={$otherCustomer->id}", ['body' => 'Private message'])
            ->assertNotFound();

        $this->actingAs($staff)->get('/support-chat?direct=1')->assertOk()->assertSee($customer->name);
        $this->get("/support-chat?dm=1&direct=1&contact={$customer->id}")
            ->assertOk()->assertSee('Customer message for staff.');
        $this->post("/support-chat?dm=1&direct=1&contact={$customer->id}", ['body' => 'Staff can help you with the order.'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_messages', [
            'user_id' => $customer->id, 'sender_id' => $staff->id,
            'body' => 'Staff can help you with the order.', 'is_staff_reply' => true,
        ]);

        $this->actingAs($driver)->get('/support-chat?direct=1')->assertOk()->assertSee($customer->name);
        $this->get("/support-chat?dm=1&direct=1&contact={$customer->id}")
            ->assertOk()->assertSee('Please call before delivery.');
        $this->post("/support-chat?dm=1&direct=1&contact={$customer->id}", ['body' => 'Our rider will call you.'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_messages', [
            'user_id' => $customer->id, 'sender_id' => $driver->id,
            'body' => 'Our rider will call you.', 'is_staff_reply' => true,
        ]);
        $this->actingAs($customer)->get("/support-chat?dm=1&direct=1&contact={$admin->id}")->assertOk();
        $this->get("/support-chat?dm=1&direct=1&contact={$staff->id}")->assertOk();

        $notification = UserNotification::create(['user_id' => $customer->id, 'title' => 'Test notice', 'body' => 'Hello']);
        $this->get('/notifications/summary')->assertOk()->assertJsonPath('unread_count', 1);
        $this->post("/notifications/{$notification->id}/read")->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($staff)->get('/attendance')->assertOk();
        $this->get('/monitoring')->assertForbidden();
        $this->actingAs($driver)->get('/driver')->assertOk();
        $this->get('/inventory')->assertNotFound();

        $alert = Alert::create([
            'type' => 'ph_low', 'severity' => 'warning', 'title' => 'Low pH test',
            'description' => 'Test alert', 'dedupe_key' => 'test-alert', 'status' => 'new',
        ]);
        $this->actingAs($admin)->post("/alerts/{$alert->id}/acknowledge")->assertRedirect();
        $this->assertSame('acknowledged', $alert->fresh()->status);
        $this->post("/alerts/{$alert->id}/resolve", ['resolution_notes' => 'Resolved during test'])->assertRedirect();
        $this->assertSame('resolved', $alert->fresh()->status);
        $this->get('/reports?type=user_activity')->assertOk();
    }

    public function test_admin_user_creation_and_self_protection(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $this->get('/users/create')->assertOk();
        $this->post('/users', [
            'name' => 'New staff', 'username' => 'new-staff', 'email' => 'new-staff@example.test', 'role' => 'staff',
        ])->assertRedirect();
        $created = User::where('username', 'new-staff')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertNotEmpty(session('temp_password'));
        $this->post('/users', [
            'name' => 'New driver', 'username' => 'new-driver', 'email' => 'new-driver@example.test', 'role' => 'driver',
        ])->assertRedirect();

        $manager = $this->makeUser('manager');
        $this->actingAs($manager)->get('/users/create')->assertForbidden();
        $this->post('/users', [
            'name' => 'Manager-created driver', 'username' => 'manager-driver',
            'email' => 'manager-driver@example.test', 'role' => 'driver',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'manager-driver']);

        $this->actingAs($admin);
        $this->put("/users/{$admin->id}", [
            'name' => $admin->name, 'username' => $admin->username, 'email' => $admin->email,
            'role' => 'staff', 'is_active' => 0,
        ])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->post("/users/{$created->id}/reset-password")->assertRedirect();
        $this->assertTrue($created->fresh()->must_change_password);
    }

    public function test_legacy_readings_are_copied_and_original_data_is_archived(): void
    {
        Schema::dropIfExists('readings_legacy_archive');
        Schema::dropIfExists('readings');
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 40)->default('esp32-01');
            $table->unsignedSmallInteger('raw')->nullable();
            $table->float('voltage')->nullable();
            $table->float('ph')->nullable();
            $table->string('status', 10);
            $table->timestamps();
        });
        DB::table('readings')->insert([
            'device_id' => 'LEGACY-ESP32',
            'raw' => 2100,
            'voltage' => 2.1,
            'ph' => 7.4,
            'status' => 'NORMAL',
            'created_at' => '2026-12-11 08:00:00',
            'updated_at' => '2026-12-11 08:00:00',
        ]);

        $migration = require database_path('migrations/2026_12_11_000002_upgrade_legacy_readings_schema.php');
        $migration->up();

        $reading = Reading::firstOrFail();
        $device = Device::where('device_id', 'LEGACY-ESP32')->firstOrFail();
        $this->assertSame($device->id, $reading->device_id);
        $this->assertSame(7.4, $reading->ph_value);
        $this->assertSame(2100, $reading->raw_voltage_mv);
        $this->assertSame('normal', $reading->status);
        $this->assertDatabaseHas('readings_legacy_archive', ['raw' => 2100, 'ph' => 7.4, 'status' => 'NORMAL']);
    }

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'name' => ucfirst($role).' Test', 'username' => $role.'-'.uniqid(),
            'email' => $role.'-'.uniqid().'@example.test', 'role' => $role,
            'is_active' => true, 'must_change_password' => false,
        ]);
    }
}

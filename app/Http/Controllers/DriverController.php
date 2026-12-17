<?php

namespace App\Http\Controllers;

use App\Models\Container;
use App\Models\Order;
use App\Services\OrderNotificationService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Mga delivery na assigned sa driver, kasama ang status updates at container scan flow.
class DriverController extends Controller
{
    public function index(Request $request)
    {
        $driverId = $request->user()->id;
        $deliveryQuery = Order::whereIn('status', ['out_for_delivery', 'delivery_failed'])
            ->where('assigned_driver_id', $driverId);
        $orders = (clone $deliveryQuery)->with('customer')
            ->latest()->limit(30)->get();
        $containers = Container::whereIn('status', ['available', 'in_use'])->orderBy('code')->limit(30)->get();
        $containersCount = Container::whereIn('status', ['available', 'in_use'])->count();
        $deliveriesCount = (clone $deliveryQuery)->count();
        $dayStart = now('Asia/Manila')->startOfDay()->utc();
        $dayEnd = $dayStart->copy()->addDay();
        $completedToday = Order::where('delivered_by', $driverId)
            ->where('status', 'delivered')
            ->where('delivered_at', '>=', $dayStart)
            ->where('delivered_at', '<', $dayEnd)
            ->count();
        $availableContainers = Container::where('status', 'available')->count();

        return view('driver.index', compact('orders', 'containers', 'deliveriesCount', 'completedToday', 'availableContainers', 'containersCount'));
    }

    public function scan(Request $request)
    {
        $orderNumber = trim((string) $request->query('order', ''));
        $error = null;
        $order = null;

        if ($orderNumber !== '') {
            $order = Order::with(['customer', 'items'])
                ->where('order_number', $orderNumber)
                ->whereIn('status', ['out_for_delivery', 'delivery_failed'])
                ->where('assigned_driver_id', $request->user()->id)
                ->first();
            if (! $order) {
                $error = 'That delivery was not found or is not ready for a driver update.';
            }
        }

        return view('driver.scan', compact('orderNumber', 'order', 'error'));
    }

    public function receipt(Request $request, Order $order)
    {
        abort_unless(
            (in_array($order->status, ['out_for_delivery', 'delivery_failed'], true)
                && (int) $order->assigned_driver_id === (int) $request->user()->id)
                || ($order->status === 'delivered' && (int) $order->delivered_by === (int) $request->user()->id),
            404
        );

        $order->load('items');

        return view('storefront.receipt', [
            'order' => $order,
            'customerReceipt' => false,
            'receiptBackUrl' => route('driver.dashboard'),
        ]);
    }

    public function updateOrder(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'exists:orders,delivery_token'],
            'status' => ['required', 'in:out_for_delivery,delivered,delivery_failed'],
        ]);
        $order = DB::transaction(function () use ($data, $request) {
            $order = Order::where('delivery_token', $data['token'])->lockForUpdate()->firstOrFail();
            if ((int) $order->assigned_driver_id !== (int) $request->user()->id) {
                throw ValidationException::withMessages(['token' => 'This delivery is assigned to another driver or has not been assigned yet.']);
            }
            $allowed = $order->status === 'out_for_delivery'
                ? ['delivered', 'delivery_failed']
                : ($order->status === 'delivery_failed' ? ['out_for_delivery'] : []);
            if (! in_array($data['status'], $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'This order can no longer be updated from its current status.']);
            }
            $order->update([
                'status' => $data['status'],
                'delivered_by' => $request->user()->id,
                'delivered_at' => $data['status'] === 'delivered' ? now() : null,
            ]);
            OrderNotificationService::statusUpdated($order);

            return $order;
        });

        Audit::log('driver.order_status_updated', $order, ['status' => $order->status]);
        if ($order->status === 'delivered') {
            return redirect()->route('driver.dashboard')->with('success', "Order {$order->order_number} marked as delivered.");
        }

        return redirect()->route('driver.scan', ['order' => $order->order_number])
            ->with('success', 'Order status updated.');
    }

    public function updateContainer(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'exists:containers,code'],
            'status' => ['required', 'in:available,in_use'],
        ]);
        $container = DB::transaction(function () use ($data) {
            $container = Container::where('code', $data['code'])->lockForUpdate()->firstOrFail();
            if (! in_array($container->status, ['available', 'in_use'], true)) {
                throw ValidationException::withMessages(['status' => 'This container needs inspection or station maintenance and cannot be changed by a driver.']);
            }
            $container->update(['status' => $data['status']]);

            return $container;
        });

        Audit::log('driver.container_status_updated', $container, ['status' => $container->status]);

        return redirect()->route('driver.scan', ['type' => 'container', 'code' => $container->code])
            ->with('success', 'Container status updated.');
    }
}

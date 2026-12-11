<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderNotificationService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderManagementController extends Controller
{
    public function index()
    {
        $orders = Order::with(['customer', 'items', 'assignedRider'])->latest()->paginate(15);
        $drivers = User::where('role', 'driver')->orderBy('name')->get(['id', 'name', 'is_active']);

        return view('orders.manage', compact('orders', 'drivers'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', 'in:processing,refilling,out_for_delivery,cancelled']]);
        DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $transitions = [
                'pending' => ['processing', 'cancelled'],
                'confirmed' => ['processing', 'refilling', 'out_for_delivery', 'cancelled'],
                'processing' => ['refilling', 'cancelled'],
                'preparing' => ['refilling', 'out_for_delivery', 'cancelled'],
                'refilling' => ['out_for_delivery', 'cancelled'],
                'delivery_failed' => ['out_for_delivery', 'cancelled'],
            ];
            if (! in_array($data['status'], $transitions[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'That order status change is not allowed. Refresh the order list and try again.']);
            }
            if ($data['status'] === 'out_for_delivery'
                && (! $locked->assigned_driver_id || ! User::whereKey($locked->assigned_driver_id)->where('role', 'driver')->where('is_active', true)->exists())) {
                throw ValidationException::withMessages(['status' => 'Assign an active delivery driver before marking this order as on the way.']);
            }
            if ($data['status'] === 'cancelled') {
                foreach ($locked->items as $item) {
                    if ($item->product_id) {
                        Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }
            $locked->update(['status' => $data['status']]);
            OrderNotificationService::statusUpdated($locked);
        });

        $order->refresh();
        Audit::log('order.status_updated', $order, ['status' => $order->status]);

        return back()->with('success', "Order {$order->order_number} updated.");
    }

    public function assignRider(Request $request, Order $order)
    {
        $data = $request->validate([
            'driver_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'driver')->where('is_active', true)),
            ],
        ]);

        $previousDriverId = null;
        $order = DB::transaction(function () use ($data, $order, &$previousDriverId) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['delivered', 'cancelled'], true)) {
                throw ValidationException::withMessages(['driver_id' => 'A rider cannot be assigned to a completed or cancelled order.']);
            }
            if ($locked->status === 'out_for_delivery' && empty($data['driver_id'])) {
                throw ValidationException::withMessages(['driver_id' => 'An active delivery cannot be left without an assigned rider.']);
            }

            $previousDriverId = $locked->assigned_driver_id ? (int) $locked->assigned_driver_id : null;
            $locked->update(['assigned_driver_id' => $data['driver_id'] ?? null]);
            $locked->load('assignedRider');
            OrderNotificationService::riderAssignmentChanged($locked, $previousDriverId);

            return $locked;
        });

        Audit::log('order.rider_assigned', $order, ['assigned_driver_id' => $data['driver_id'] ?? null]);

        return back()->with('success', empty($data['driver_id'])
            ? "Rider assignment cleared for {$order->order_number}."
            : "Rider assigned to {$order->order_number}.");
    }
}

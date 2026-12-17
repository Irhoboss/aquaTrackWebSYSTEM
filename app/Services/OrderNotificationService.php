<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\UserNotification;

// Gumagawa ng in-app notifications para sa mga pagbabago sa order.
class OrderNotificationService
{
    public static function orderPlaced(Order $order): void
    {
        $body = "Order {$order->order_number} from {$order->customer_name} is waiting for confirmation.";
        $url = route('operations.orders.index');

        User::query()
            ->where('is_active', true)
            ->whereIn('role', ['admin', 'owner', 'manager', 'staff'])
            ->pluck('id')
            ->each(fn ($userId) => self::create((int) $userId, 'New order received', $body, $url));

        self::customer($order, 'Order received', "Your order {$order->order_number} was received and is waiting for confirmation.");
    }

    public static function statusUpdated(Order $order): void
    {
        self::customer(
            $order,
            "Order update: {$order->status_label}",
            "Order {$order->order_number} is now {$order->status_label}."
        );
    }

    public static function riderAssignmentChanged(Order $order, ?int $previousDriverId): void
    {
        $currentDriverId = $order->assigned_driver_id ? (int) $order->assigned_driver_id : null;

        if ($previousDriverId === $currentDriverId) {
            return;
        }

        if ($previousDriverId) {
            self::create(
                $previousDriverId,
                'Delivery reassigned',
                "Order {$order->order_number} is no longer assigned to you.",
                route('driver.dashboard')
            );
        }

        if ($currentDriverId) {
            $driverUrl = in_array($order->status, ['out_for_delivery', 'delivery_failed'], true)
                ? route('driver.scan', ['order' => $order->order_number])
                : route('driver.dashboard');

            self::create(
                $currentDriverId,
                'Delivery assigned',
                "Order {$order->order_number} has been assigned to you.",
                $driverUrl
            );

            self::customer(
                $order,
                'Rider assigned',
                "{$order->assignedRider?->name} has been assigned to order {$order->order_number}."
            );

            return;
        }

        self::customer(
            $order,
            'Rider assignment updated',
            "The rider assignment for order {$order->order_number} has been cleared. The station is arranging delivery."
        );
    }

    private static function customer(Order $order, string $title, string $body): void
    {
        if (! $order->user_id) {
            return;
        }

        self::create((int) $order->user_id, $title, $body, route('orders.show', $order));
    }

    private static function create(int $userId, string $title, string $body, string $url): void
    {
        UserNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);
    }
}

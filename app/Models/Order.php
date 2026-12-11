<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['user_id', 'order_number', 'delivery_token', 'status', 'total', 'delivery_fee', 'customer_name', 'phone', 'delivery_address', 'note', 'delivered_at', 'delivered_by', 'assigned_driver_id'];

    protected $casts = ['total' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'delivered_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rider()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function assignedRider()
    {
        return $this->belongsTo(User::class, 'assigned_driver_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Order received',
            'confirmed', 'processing' => 'Processing',
            'preparing', 'refilling' => 'Refilling',
            'out_for_delivery' => 'On the way',
            'delivery_failed' => 'Delivery retry',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => str($this->status)->replace('_', ' ')->title(),
        };
    }

    public function getProgressStepAttribute(): int
    {
        return match ($this->status) {
            'pending' => 0,
            'confirmed', 'processing' => 1,
            'preparing', 'refilling' => 2,
            'out_for_delivery', 'delivery_failed' => 3,
            'delivered' => 4,
            default => -1,
        };
    }

    public function getProgressPercentAttribute(): int
    {
        return match ($this->status) {
            'processing', 'confirmed' => 25,
            'refilling', 'preparing' => 55,
            'out_for_delivery', 'delivery_failed' => 80,
            'delivered' => 100,
            default => 0,
        };
    }
}

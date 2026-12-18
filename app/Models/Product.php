<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const AVAILABILITY = [
        'available' => 'Available',
        'refilling' => 'Refilling',
        'unavailable' => 'Not available',
    ];

    protected $fillable = [
        'name', 'description', 'price', 'stock', 'unit', 'image_path', 'is_active', 'availability_status',
    ];

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function canBeOrdered(): bool
    {
        return $this->is_active && $this->availability_status === 'available' && $this->stock > 0;
    }

    public function getShopAvailabilityAttribute(): string
    {
        if (!$this->is_active || $this->availability_status === 'unavailable' || $this->stock < 1) {
            return 'unavailable';
        }

        return $this->availability_status === 'refilling' ? 'refilling' : 'available';
    }

    public function getShopAvailabilityLabelAttribute(): string
    {
        return self::AVAILABILITY[$this->shop_availability] ?? 'Not available';
    }
}

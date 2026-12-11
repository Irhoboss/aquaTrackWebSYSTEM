<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime'];

    public function getIconAttribute(): string
    {
        if ($this->alert_id) {
            return 'bi-exclamation-triangle';
        }

        $title = mb_strtolower($this->title);

        if (str_contains($title, 'rider') || str_contains($title, 'delivery')) {
            return 'bi-truck';
        }

        if (str_contains($title, 'order')) {
            return 'bi-receipt';
        }

        return 'bi-bell';
    }
}

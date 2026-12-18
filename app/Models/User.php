<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'username', 'email', 'phone', 'role', 'is_active', 'must_change_password', 'avatar', 'password', 'duty_status', 'vehicle_info', 'vehicle_route', 'vehicle_capacity_gallons', 'default_delivery_address', 'default_delivery_notes'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_acknowledged_at' => 'datetime',
            'age_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public const ROLES = [
        'admin' => 'Administrator', 'owner' => 'Owner / Administrator',
        'manager' => 'Manager', 'staff' => 'Staff / Employee',
        'driver' => 'Delivery Driver', 'customer' => 'Customer',
    ];

    public function inbox(): HasMany { return $this->hasMany(UserNotification::class); }
    public function cartItems(): HasMany { return $this->hasMany(CartItem::class); }
    public function auditLogs(): HasMany { return $this->hasMany(AuditLog::class); }
    public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class); }

    public function getRoleLabelAttribute(): string { return self::ROLES[$this->role] ?? $this->role; }

    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            // Direct serving via Laravel works on hosting plans that don't support storage symlinks.
            return route('profile.avatar', ['filename' => basename($this->avatar)]);
        }
        return null;
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', trim($this->name)))->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}

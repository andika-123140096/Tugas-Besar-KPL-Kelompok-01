<?php

namespace App\Models;

use App\AccountLockReason;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['full_name', 'username', 'phone', 'password', 'address', 'delivery_landmark', 'village', 'district', 'regency', 'province'])]
#[Hidden(['password', 'remember_token', 'session_version', 'blocked_reason'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $attributes = ['role' => 'pembeli', 'session_version' => 0];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => UserRole::class, 'locked_at' => 'immutable_datetime', 'lock_reason' => AccountLockReason::class, 'session_version' => 'integer'];
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function statusLabel(): string
    {
        if (! $this->isLocked()) {
            return 'Aktif';
        }

        return $this->lock_reason === AccountLockReason::Blocked ? 'Diblokir' : 'Menunggu password baru';
    }

    /** @return HasMany<UserSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    /** @return HasMany<PasswordResetToken, $this> */
    public function passwordResetTokens(): HasMany
    {
        return $this->hasMany(PasswordResetToken::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    /** @return HasMany<CartItem, $this> */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}

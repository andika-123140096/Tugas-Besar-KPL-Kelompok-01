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
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $attributes = ['role' => 'pembeli'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => UserRole::class, 'locked_at' => 'immutable_datetime', 'lock_reason' => AccountLockReason::class];
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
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
}

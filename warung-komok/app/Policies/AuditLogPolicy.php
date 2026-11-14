<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\UserRole;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isLocked() && $user->role === UserRole::Owner;
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->viewAny($user);
    }
}

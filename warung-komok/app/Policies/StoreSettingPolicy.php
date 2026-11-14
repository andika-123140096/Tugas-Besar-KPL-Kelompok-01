<?php

namespace App\Policies;

use App\Models\User;
use App\UserRole;

class StoreSettingPolicy
{
    public function view(User $user): bool
    {
        return ! $user->isLocked() && $user->role === UserRole::Owner;
    }

    public function update(User $user): bool
    {
        return $this->view($user);
    }
}

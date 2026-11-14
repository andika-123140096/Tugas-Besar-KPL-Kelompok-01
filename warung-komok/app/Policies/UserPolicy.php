<?php

namespace App\Policies;

use App\AccountLockReason;
use App\Models\User;
use App\UserRole;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isLocked() && in_array($actor->role, [UserRole::Staf, UserRole::Owner], true);
    }

    public function view(User $actor, User $target): bool
    {
        return ! $actor->isLocked() && ($actor->is($target) || $this->manage($actor, $target));
    }

    public function update(User $actor, User $target): bool
    {
        return ! $actor->isLocked() && $actor->is($target);
    }

    public function create(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Owner;
    }

    public function manage(User $actor, User $target): bool
    {
        if ($actor->isLocked()) {
            return false;
        }

        return ($actor->role === UserRole::Staf && $target->role === UserRole::Pembeli)
            || ($actor->role === UserRole::Owner && $target->role === UserRole::Staf);
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $this->manage($actor, $target) && $target->lock_reason !== AccountLockReason::Blocked;
    }

    public function block(User $actor, User $target): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Staf && $target->role === UserRole::Pembeli;
    }

    public function unblock(User $actor, User $target): bool
    {
        return $this->block($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Owner && $target->role === UserRole::Staf;
    }

    public function manageAddress(User $actor, User $target): bool
    {
        return $this->update($actor, $target) && $actor->role === UserRole::Pembeli;
    }
}

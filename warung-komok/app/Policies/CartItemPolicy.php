<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;
use App\UserRole;

class CartItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Pembeli;
    }

    public function create(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Pembeli;
    }

    public function manage(User $actor, CartItem $item): bool
    {
        return ! $actor->isLocked()
            && $actor->role === UserRole::Pembeli
            && $item->user_id === $actor->id;
    }
}

<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\UserRole;

class OrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Pembeli;
    }

    public function create(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Pembeli;
    }

    public function view(User $actor, Order $order): bool
    {
        return ! $actor->isLocked()
            && $actor->role === UserRole::Pembeli
            && $order->user_id === $actor->id;
    }

    public function uploadProof(User $actor, Order $order): bool
    {
        return $this->view($actor, $order);
    }

    public function manageOrders(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Staf;
    }

    public function viewStatistics(User $actor): bool
    {
        return ! $actor->isLocked() && $actor->role === UserRole::Owner;
    }
}

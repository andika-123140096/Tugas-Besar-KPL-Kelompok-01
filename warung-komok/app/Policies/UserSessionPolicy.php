<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserSession;

class UserSessionPolicy
{
    public function view(User $actor, UserSession $session): bool
    {
        return ! $actor->isLocked() && (int) $session->user_id === (int) $actor->getKey();
    }

    public function delete(User $actor, UserSession $session): bool
    {
        return $this->view($actor, $session)
            && (! request()->hasSession() || $session->getKey() !== request()->session()->getId());
    }
}

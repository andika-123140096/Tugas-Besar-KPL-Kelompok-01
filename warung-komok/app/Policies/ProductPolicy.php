<?php



namespace App\Policies;



use App\Models\User;

use App\UserRole;



class ProductPolicy

{

    public function before(User $user): ?bool

    {

        return ! $user->isLocked() && $user->role === UserRole::Staf ? true : null;

    }



    public function manageProducts(User $user): bool

    {

        return ! $user->isLocked() && $user->role === UserRole::Staf;

    }

}


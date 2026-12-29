<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPemilik() && $user->is_active;
    }

    public function view(User $user, User $account): bool
    {
        return $user->isPemilik() && $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->isPemilik() && $user->is_active;
    }

    public function update(User $user, User $account): bool
    {
        return $user->isPemilik() && $user->is_active;
    }

    public function delete(User $user, User $account): bool
    {
        return false;
    }
}

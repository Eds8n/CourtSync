<?php

namespace App\Policies;

use App\Models\Terrain;
use App\Models\User;

class TerrainPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Terrain $terrain): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function update(User $user, Terrain $terrain): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function delete(User $user, Terrain $terrain): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function restore(User $user, Terrain $terrain): bool
    {
        return false;
    }

    public function forceDelete(User $user, Terrain $terrain): bool
    {
        return false;
    }
}
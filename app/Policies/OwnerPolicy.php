<?php

namespace App\Policies;

use App\Models\Owner;
use App\Models\User;

class OwnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('residents.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('residents.manage');
    }

    public function update(User $user, Owner $owner): bool
    {
        return $user->can('residents.manage');
    }
}

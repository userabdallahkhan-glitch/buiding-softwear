<?php

namespace App\Policies;

use App\Models\Society;
use App\Models\User;

class SocietyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Society Admin', 'Treasurer']);
    }

    public function update(User $user, Society $society): bool
    {
        return $user->hasRole('Society Admin');
    }
}

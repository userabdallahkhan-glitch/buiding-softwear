<?php

namespace App\Policies;

use App\Models\Flat;
use App\Models\User;

class FlatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Society Admin', 'Treasurer', 'Maintenance Staff']);
    }

    public function view(User $user, Flat $flat): bool
    {
        if ($user->can('flats.view')) {
            return true;
        }

        if ($user->hasRole('Owner') && $flat->owners()->where('user_id', $user->id)->whereNull('ownership_end')->exists()) {
            return true;
        }

        return $user->hasRole('Tenant') && $flat->activeTenant()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Society Admin');
    }

    public function update(User $user, Flat $flat): bool
    {
        return $user->hasRole('Society Admin');
    }

    public function delete(User $user, Flat $flat): bool
    {
        return $user->hasRole('Society Admin');
    }
}

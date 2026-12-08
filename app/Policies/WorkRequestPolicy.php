<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkRequest;

class WorkRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('work_requests.view_all');
    }

    public function create(User $user): bool
    {
        return $user->can('work_requests.create') || $user->can('work_requests.view_all');
    }

    public function update(User $user, WorkRequest $workRequest): bool
    {
        return $user->can('work_requests.assign') || $user->can('work_requests.update_assigned');
    }
}

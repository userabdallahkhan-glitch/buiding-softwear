<?php

namespace App\Actions;

use App\Models\Society;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InviteUserAction
{
    /**
     * Find an existing user by email or create a new invite-only user, assign the role,
     * and send an invite notification when newly created.
     */
    public function execute(string $name, string $email, ?string $phone, string $role): User
    {
        $user = User::query()->where('email', $email)->first();
        $isNew = false;

        if (! $user) {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => Hash::make(Str::random(32)),
                'locale' => 'en',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $isNew = true;
        }

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        if ($isNew) {
            $societyName = Society::current()?->name ?? config('app.name');
            $user->notify(new AccountInviteNotification($societyName));
        }

        return $user;
    }
}

<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('billing.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->can('billing.view')) {
            return true;
        }

        if ($invoice->billed_to_user_id === $user->id) {
            return true;
        }

        return $invoice->flat->owners()->where('user_id', $user->id)->whereNull('ownership_end')->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('billing.manage');
    }
}

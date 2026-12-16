<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST]);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST])) {
            return true;
        }

        return $user->role === User::ROLE_PATIENT
            && $invoice->patient?->user_id === $user->id;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        if ($invoice->status === 'paid') {
            return false;
        }

        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST]);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        if ($invoice->status === 'paid' || $invoice->status === 'void') {
            return false;
        }

        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST]);
    }
}

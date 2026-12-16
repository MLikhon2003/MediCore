<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_DOCTOR]);
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_DOCTOR])) {
            return true;
        }

        return $user->role === User::ROLE_PATIENT && $patient->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST]);
    }

    public function update(User $user, Patient $patient): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST])) {
            return true;
        }

        return $user->role === User::ROLE_PATIENT && $patient->user_id === $user->id;
    }
}

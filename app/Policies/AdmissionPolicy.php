<?php

namespace App\Policies;

use App\Models\Admission;
use App\Models\User;

class AdmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_DOCTOR]);
    }

    public function view(User $user, Admission $admission): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_DOCTOR])) {
            return true;
        }

        return $user->role === User::ROLE_PATIENT
            && $admission->patient?->user_id === $user->id;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole([User::ROLE_RECEPTIONIST, User::ROLE_ADMIN]);
    }
}

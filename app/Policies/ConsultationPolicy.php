<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        if ($user->role === User::ROLE_DOCTOR) {
            return $consultation->doctor_id === $user->doctor?->id;
        }

        return $user->role === User::ROLE_PATIENT
            && $consultation->patient?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_DOCTOR;
    }

    public function update(User $user, Consultation $consultation): bool
    {
        return $user->role === User::ROLE_DOCTOR
            && $consultation->doctor_id === $user->doctor?->id;
    }
}

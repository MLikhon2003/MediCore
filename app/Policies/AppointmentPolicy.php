<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST])) {
            return true;
        }

        if ($user->role === User::ROLE_DOCTOR) {
            return $appointment->doctor_id === $user->doctor?->id;
        }

        return $user->role === User::ROLE_PATIENT
            && $appointment->patient?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole([User::ROLE_PATIENT, User::ROLE_RECEPTIONIST, User::ROLE_ADMIN]);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole([User::ROLE_ADMIN, User::ROLE_RECEPTIONIST])) {
            return true;
        }

        return $user->role === User::ROLE_PATIENT
            && $appointment->patient?->user_id === $user->id;
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->hasRole([User::ROLE_RECEPTIONIST, User::ROLE_ADMIN]);
    }

    public function manageQueue(User $user, Appointment $appointment): bool
    {
        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        return $user->role === User::ROLE_DOCTOR
            && $appointment->doctor_id === $user->doctor?->id;
    }
}

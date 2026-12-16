<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class WalkInClaimService
{
    /**
     * Register a patient user and optionally claim an existing unclaimed walk-in patient record.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerAndMaybeClaim(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $isClaiming = ! empty($data['patient_code']) || ! empty($data['claim_code']);

            if ($isClaiming) {
                $patientCode = strtoupper(trim((string) ($data['patient_code'] ?? '')));
                $claimCode = strtoupper(trim((string) ($data['claim_code'] ?? '')));
                $phone = trim((string) ($data['phone'] ?? ''));
                $dateOfBirth = trim((string) ($data['date_of_birth'] ?? ''));

                $patient = Patient::query()
                    ->where('patient_code', $patientCode)
                    ->whereNull('user_id')
                    ->where('phone', $phone)
                    ->whereDate('date_of_birth', $dateOfBirth)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $patient
                    || empty($patient->claim_code_hash)
                    || ! Hash::check($claimCode, $patient->claim_code_hash)
                ) {
                    throw ValidationException::withMessages([
                        'claim_code' => [
                            'The provided Patient Code, Claim Code, Phone, or Date of Birth did not match our records.',
                        ],
                    ]);
                }

                $user = User::create([
                    'name' => (string) $data['name'],
                    'email' => (string) $data['email'],
                    'password' => (string) $data['password'],
                    'role' => User::ROLE_PATIENT,
                    'is_active' => true,
                ]);

                $patient->update([
                    'user_id' => $user->id,
                    'claim_code_hash' => null,
                ]);

                return $user;
            }

            $user = User::create([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'password' => (string) $data['password'],
                'role' => User::ROLE_PATIENT,
                'is_active' => true,
            ]);

            Patient::create([
                'user_id' => $user->id,
                'patient_code' => $this->generateNextPatientCode(),
                'full_name' => (string) $data['name'],
                'phone' => (string) $data['phone'],
                'date_of_birth' => (string) $data['date_of_birth'],
                'gender' => (string) ($data['gender'] ?? 'other'),
                'blood_group' => $data['blood_group'] ?? null,
            ]);

            return $user;
        });
    }

    public function generateNextPatientCode(): string
    {
        $year = now()->format('Y');
        $prefix = "PAT-{$year}-";

        $latest = Patient::query()
            ->where('patient_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('patient_code');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }
}

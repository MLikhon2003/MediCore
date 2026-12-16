<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in([User::ROLE_DOCTOR, User::ROLE_RECEPTIONIST, User::ROLE_ADMIN])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'department_id' => ['required_if:role,doctor', 'nullable', 'exists:departments,id'],
            'qualification' => ['required_if:role,doctor', 'nullable', 'string', 'max:255'],
            'specialization' => ['required_if:role,doctor', 'nullable', 'string', 'max:255'],
            'registration_no' => ['required_if:role,doctor', 'nullable', 'string', 'max:100', 'unique:doctors,registration_no'],
            'consultation_fee_bdt' => ['required_if:role,doctor', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
            'invite_code' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $expectedCode = config('services.staff_registration.invite_code');
                if (filled($expectedCode)) {
                    $provided = (string) $this->input('invite_code', '');
                    if (! hash_equals((string) $expectedCode, $provided)) {
                        $validator->errors()->add('invite_code', 'The provided staff access code is invalid.');
                    }
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WalkInPatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'allergies_text' => ['nullable', 'string', 'max:500'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'doctor_shift_id' => ['required', 'integer', 'exists:doctor_shifts,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'reason_for_visit' => ['nullable', 'string', 'max:500'],
        ];
    }
}

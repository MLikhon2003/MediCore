<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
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
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'doctor_shift_id' => ['required', 'integer', 'exists:doctor_shifts,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'reason_for_visit' => ['nullable', 'string', 'max:500'],
        ];
    }
}

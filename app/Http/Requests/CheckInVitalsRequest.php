<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckInVitalsRequest extends FormRequest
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
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:300'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:200'],
            'pulse_bpm' => ['nullable', 'integer', 'min:20', 'max:250'],
            'temperature_c' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'spo2_percent' => ['nullable', 'integer', 'min:40', 'max:100'],
            'weight_kg' => ['nullable', 'numeric', 'min:0.5', 'max:400'],
        ];
    }
}

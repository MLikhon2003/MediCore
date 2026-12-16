<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdmitPatientRequest extends FormRequest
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
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'admitting_doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'bed_id' => ['required', 'integer', 'exists:beds,id'],
            'admission_reason' => ['required', 'string', 'max:2000'],
        ];
    }
}

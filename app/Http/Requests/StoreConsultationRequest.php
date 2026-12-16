<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultationRequest extends FormRequest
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
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'history_of_illness' => ['nullable', 'string', 'max:4000'],
            'examination_findings' => ['nullable', 'string', 'max:4000'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'clinical_advice' => ['nullable', 'string', 'max:4000'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:today'],
            'ai_draft_used' => ['nullable', 'boolean'],
        ];
    }
}

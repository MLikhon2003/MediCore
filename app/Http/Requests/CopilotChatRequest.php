<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CopilotChatRequest extends FormRequest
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
            'context_type' => ['required', 'in:department,triage,soap,billing,patient_explain,admin'],
            'entity_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'max:1500'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroqSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'groq_api_key' => ['nullable', 'string', 'min:20', 'max:255'],
            'groq_model_primary' => ['required', 'string', 'max:100'],
            'groq_model_fallback' => ['required', 'string', 'max:100'],
            'groq_enabled' => ['nullable', 'boolean'],
        ];
    }
}

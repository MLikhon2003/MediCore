<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordPaymentRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'payment_method' => ['required', 'in:cash,card,mobile_banking,bank_transfer'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ];
    }
}

<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class CreateMembershipCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc,dns'],
            'phone' => ['required', 'string', 'max:32'],
            'programInterest' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['ZMW'])],
            'paymentMethod' => ['required', Rule::in(['mobile-money', 'card', 'physical'])],
            'returnPath' => ['required_if:paymentMethod,mobile-money,card', 'nullable', 'string', 'max:2048', 'regex:/^\/(?!\/)[^\s]*$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')),
            'programInterest' => trim((string) $this->input('programInterest')),
            'currency' => strtoupper(trim((string) $this->input('currency', 'ZMW'))),
        ]);
    }
}

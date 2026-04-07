<?php

namespace App\Http\Requests\Checkout;

use App\Services\AppSettingsService;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class CreateBookCodOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $buyerTypes = app(AppSettingsService::class)->buyerTypes();

        return [
            'productSlug' => ['required', 'string'],
            'formatType' => ['nullable', Rule::in(['hardcopy'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'buyerType' => ['required', Rule::in($buyerTypes)],
            'email' => ['required', 'email:rfc,dns'],
            'phone' => ['required', 'string', 'max:32'],
            'organizationName' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('buyerType'), ['corporate', 'wholesale'], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'currency' => ['required', Rule::in(['ZMW'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'formatType' => $this->input('formatType') ?: 'hardcopy',
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')),
            'organizationName' => trim((string) $this->input('organizationName')),
            'currency' => strtoupper(trim((string) $this->input('currency'))),
        ]);
    }
}

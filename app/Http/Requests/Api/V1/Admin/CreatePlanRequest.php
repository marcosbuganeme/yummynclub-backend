<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'interval' => ['required', 'string', Rule::in(['day', 'week', 'month', 'year'])],
            'interval_count' => ['required', 'integer', 'min:1'],
            'stripe_price_id' => ['nullable', 'string', 'max:255'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome é obrigatório.',
            'amount.required' => 'O valor é obrigatório.',
            'amount.numeric' => 'O valor deve ser um número.',
            'amount.min' => 'O valor deve ser maior ou igual a zero.',
            'currency.required' => 'A moeda é obrigatória.',
            'currency.size' => 'A moeda deve ter 3 caracteres (ex: BRL, USD).',
            'interval.required' => 'O intervalo é obrigatório.',
            'interval.in' => 'O intervalo deve ser: day, week, month ou year.',
            'interval_count.required' => 'A contagem do intervalo é obrigatória.',
            'interval_count.integer' => 'A contagem do intervalo deve ser um número inteiro.',
            'interval_count.min' => 'A contagem do intervalo deve ser maior ou igual a 1.',
        ];
    }
}


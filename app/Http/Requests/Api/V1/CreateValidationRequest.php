<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateValidationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'validation_type' => ['required', 'string', Rule::in(['qr_code', 'totp', 'cpf'])],
            'qr_code' => ['required_if:validation_type,qr_code', 'string'],
            'partner_id' => ['required_if:validation_type,totp,cpf', 'integer', 'exists:partners,id'],
            'totp_code' => ['required_if:validation_type,totp', 'string'],
            'cpf' => ['required_if:validation_type,cpf', 'string'],
        ];
    }
}

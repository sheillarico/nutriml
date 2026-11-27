<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'in:DELETE ALL'],
            'password'     => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['confirmation.in' => 'Type DELETE ALL exactly as shown to confirm.'];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search'      => ['nullable', 'string', 'max:100'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,id'],
            'year'        => ['nullable', 'integer', 'between:2000,2100'],
            'status'      => ['nullable', Rule::in(['any', 'underweight', 'stunted', 'wasted', 'overweight'])],
            'sort'        => ['nullable', Rule::in([
                'date', 'name', 'sex', 'barangay', 'age', 'weight', 'height',
                'wfa', 'hfa', 'wfh', 'immunization', 'feeding',
            ])],
            'direction'   => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'    => ['nullable', 'integer', 'between:10,100'],
            'page'        => ['nullable', 'integer', 'min:1'],
        ];
    }
}

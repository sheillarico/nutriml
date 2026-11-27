<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateRecordsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids'             => ['required', 'array', 'min:1', 'max:500'],
            'ids.*'           => ['integer', 'distinct', 'exists:measurements,id'],
            'barangay_id'     => ['nullable', 'integer', 'exists:barangays,id'],
            'zone'            => ['nullable', 'string', 'max:4'],
            'is_ip_group'     => ['nullable', 'boolean'],
            'wfa_status'      => ['nullable', Rule::in(['N', 'MUW', 'SUW'])],
            'hfa_status'      => ['nullable', Rule::in(['N', 'MSt', 'SSt', 'T'])],
            'wfh_status'      => ['nullable', Rule::in(['N', 'MW/MAM', 'SW/SAM', 'OW', 'Ob'])],
            'deworming'       => ['nullable', 'string', 'max:255'],
            'vitamins'        => ['nullable', 'string', 'max:255'],
            'immunization'    => ['nullable', 'string', 'max:255'],
            'breastfeeding'   => ['nullable', 'string', 'max:20'],
            'recent_illness'  => ['nullable', 'string', 'max:255'],
            'feeding_program' => ['nullable', 'string', 'max:20'],
        ];
    }
}

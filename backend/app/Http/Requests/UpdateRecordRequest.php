<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_name'      => ['required', 'string', 'max:150'],
            'sex'             => ['nullable', Rule::in(['M', 'F'])],
            'date_of_birth'   => ['required', 'date', 'before_or_equal:today'],
            'guardian_name'   => ['nullable', 'string', 'max:150'],
            'is_ip_group'     => ['nullable', 'boolean'],
            'zone'            => ['nullable', 'string', 'max:4'],
            'barangay_id'     => ['required', 'integer', 'exists:barangays,id'],
            'date_measured'   => ['required', 'date', 'before_or_equal:today', 'after_or_equal:date_of_birth'],
            'weight'          => ['nullable', 'numeric', 'between:1,40'],
            'height'          => ['nullable', 'numeric', 'between:30,140'],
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

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceCorrectionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'correction_type' => ['required', Rule::in(['check_in', 'check_out', 'both'])],
            'requested_check_in_at' => ['nullable', 'required_if:correction_type,check_in,both',
                'prohibited_if:correction_type,check_out', 'date_format:Y-m-d\TH:i'],
            'requested_check_out_at' => ['nullable', 'required_if:correction_type,check_out,both',
                'prohibited_if:correction_type,check_in', 'date_format:Y-m-d\TH:i'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}

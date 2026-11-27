<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::in(['employee', 'department', 'position'])],
            'employee_id' => ['required_if:scope,employee', 'exclude_unless:scope,employee', 'integer', 'exists:employees,id'],
            'department_id' => ['required_if:scope,department', 'exclude_unless:scope,department', 'integer', 'exists:departments,id'],
            'position_id' => ['required_if:scope,position', 'exclude_unless:scope,position', 'integer', 'exists:positions,id'],
            'from' => ['required', 'date_format:Y-m-d'],
            'until' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'day_type' => ['required', Rule::in(['default', 'work', 'off'])],
            'work_shift_id' => ['nullable', 'integer', 'exists:work_shifts,id'],
            'work_location_id' => ['required_unless:day_type,off', 'nullable', 'integer', 'exists:work_locations,id'],
            'replace' => ['sometimes', 'accepted'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

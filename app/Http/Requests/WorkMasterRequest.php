<?php

namespace App\Http\Requests;

use App\Models\WorkLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WorkMasterRequest extends FormRequest
{
    public function rules(): array
    {
        $location = $this->routeIs('office.locations.*');
        $table = $location ? 'work_locations' : 'work_shifts';
        $id = $this->route('record');

        return [
            'code' => ['required', 'alpha_dash:ascii', 'max:24', Rule::unique($table)->ignore($id)],
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['required', 'boolean'],
            ...($location ? [
                'address' => ['nullable', 'string', 'max:1000'],
                'location_type' => ['required', Rule::in(array_keys(WorkLocation::TYPES))],
                'geofence_enabled' => ['required', 'boolean'],
                'latitude' => ['nullable', 'required_if:geofence_enabled,1,true', 'required_with:longitude', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'required_if:geofence_enabled,1,true', 'required_with:latitude', 'numeric', 'between:-180,180'],
                'radius_meters' => ['nullable', 'required_if:geofence_enabled,1,true', 'integer', 'between:1,10000'],
            ] : [
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
                'break_minutes' => ['required', 'integer', 'min:0', 'max:1439'],
                'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:1439'],
            ]),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper($this->input('code'))]);
        }
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->any() || $this->routeIs('office.locations.*')) {
                return;
            }

            $minutes = static fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3);
            $duration = ($minutes($this->end_time) - $minutes($this->start_time) + 1440) % 1440;
            if ((int) $this->break_minutes >= $duration) {
                $validator->errors()->add('break_minutes', 'Istirahat harus lebih singkat dari durasi shift.');
            }

            if ((int) $this->late_tolerance_minutes >= $duration - (int) $this->break_minutes) {
                $validator->errors()->add('late_tolerance_minutes', 'Toleransi harus lebih singkat dari durasi kerja efektif.');
            }
        }];
    }
}

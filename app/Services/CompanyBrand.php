<?php

namespace App\Services;

use App\Models\AttendanceSetting;

class CompanyBrand
{
    public function current(): array
    {
        $settings = AttendanceSetting::find(1);

        return [
            'name' => $settings?->application_name ?? 'TUTON HRIS',
            'company' => $settings?->company_name ?? 'CV TUTON',
        ];
    }
}

<?php

namespace App\Services;

use App\Contracts\AttendanceVerification;
use App\Models\Employee;
use App\Models\User;

class UnavailableAttendanceVerification implements AttendanceVerification
{
    public function verify(Employee $employee, ?User $actor, string $action, string $channel): ?string
    {
        return null;
    }
}

<?php

namespace App\Contracts;

use App\Models\Employee;
use App\Models\User;

interface AttendanceVerification
{
    /** Called with server-authenticated context. Return the verified method or null to deny. */
    public function verify(Employee $employee, ?User $actor, string $action, string $channel): ?string;
}

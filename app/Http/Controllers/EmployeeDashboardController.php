<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSetting;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $employee = $request->user()->loadMissing('employee.position.department')->employee;
        $today = now(AttendanceSetting::ZONE);

        return view('employee.dashboard', [
            'employee' => $employee,
            'date' => $today->locale('id')->isoFormat('dddd, D MMMM YYYY'),
            'time' => $today->format('H.i'),
            'clockStart' => $today->toIso8601String(),
            'schedule' => $employee ? WorkSchedule::with('attendance')->where('employee_id', $employee->id)
                ->where(fn ($q) => $q->where('work_date', $today->toDateString())
                    ->orWhere(fn ($night) => $night->where('work_date', $today->copy()->subDay()->toDateString())
                        ->where('is_working', true)->where('ends_at', '>', $today->toDateTimeString())))
                ->orderBy('work_date')->first() : null,
        ]);
    }
}

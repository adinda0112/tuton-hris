<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AttendanceDemo;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DemoAttendanceController extends Controller
{
    public function __invoke(Request $request, AttendanceService $service)
    {
        abort_unless(app(AttendanceDemo::class)->enabled(), 404);
        $device = $request->attributes->get('kioskDevice');
        $data = $request->validate([
            'action' => ['required', 'in:check_in,check_out'],
            'employee_number' => [$device ? 'required' : 'prohibited', 'nullable', 'string', 'max:40'],
        ]);
        $actor = $device ? null : $request->user();
        $employee = $device
            ? Employee::where('employee_number', $data['employee_number'])->where('is_active', true)->first()
            : $actor->employee;
        if (! $employee) {
            throw ValidationException::withMessages(['attendance' => 'Identitas demo tidak tersedia.']);
        }

        $record = $service->simulate($employee, $actor, $device, $data['action']);
        $label = $data['action'] === 'check_in' ? 'Masuk' : 'Pulang';
        $time = CarbonImmutable::parse($record->{$data['action'].'_at'}, 'UTC')->setTimezone('Asia/Jakarta');

        return redirect()->route($device ? 'kiosk.preview' : 'employee.vision-fixture')
            ->with('status', 'SIMULASI · '.$label.' tercatat pada '.$time->format('d/m/Y H:i:s').' WIB.');
    }
}
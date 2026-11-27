<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignScheduleRequest;
use App\Models\AttendanceSetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\ScheduleAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class WorkScheduleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'employee_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $month = CarbonImmutable::parse(($filters['month'] ?? now(AttendanceSetting::ZONE)->format('Y-m')).'-01', AttendanceSetting::ZONE);
        $query = WorkSchedule::query()->with('employee')
            ->whereBetween('work_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee.position', fn ($position) => $position->where('department_id', $id)))
            ->when($filters['q'] ?? null, fn ($q, $value) => $q->whereHas('employee', fn ($e) => $e
                ->where('name', 'like', "%{$value}%")->orWhere('employee_number', 'like', "%{$value}%")));
        $days = (clone $query)->reorder()->selectRaw('work_date, count(*) as total, sum(case when is_working then 1 else 0 end) as working')
            ->groupBy('work_date')->get()->keyBy('work_date');

        return view('office.schedule.index', [
            'records' => $query->orderBy('work_date')->orderBy('employee_id')->paginate(20)->withQueryString(),
            'days' => $days, 'month' => $month, 'filters' => $filters,
            'departments' => Department::orderBy('name')->get(),
            'employees' => Employee::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $preset = $request->filled('schedule') ? WorkSchedule::findOrFail($request->integer('schedule')) : null;

        return view('office.schedule.form', [
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'locations' => WorkLocation::where('is_active', true)->orderBy('name')->get(),
            'shifts' => WorkShift::where('is_active', true)->orderBy('name')->get(),
            'settings' => AttendanceSetting::with('defaultShift')->findOrFail(1),
            'preset' => $preset, 'today' => now(AttendanceSetting::ZONE)->toDateString(),
        ]);
    }

    public function store(AssignScheduleRequest $request, ScheduleAssignment $assignment)
    {
        $count = $assignment->assign($request->user(), $request->validated());

        return redirect()->route('office.schedules.index', ['month' => substr($request->validated('from'), 0, 7)])
            ->with('status', "$count jadwal berhasil disimpan.");
    }

    public function employee(Request $request)
    {
        $id = $request->user()->employee_id;
        $records = WorkSchedule::where('employee_id', $id)->orderByDesc('work_date')->paginate(15);

        return view('employee.schedule', compact('records'));
    }
}

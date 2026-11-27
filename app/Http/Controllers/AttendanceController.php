<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\AttendanceSetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\AttendanceOverview;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request, AttendanceOverview $overview)
    {
        $office = $request->routeIs('office.*');
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer'], 'position_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'], 'work_shift_id' => ['nullable', 'integer'],
            'work_location_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(AttendanceOverview::LABELS))],
        ]);
        $today = CarbonImmutable::now(AttendanceSetting::ZONE);
        $from = $filters['from'] ?? ($office ? $today : $today->startOfMonth())->toDateString();
        $until = $filters['until'] ?? ($office ? $from : CarbonImmutable::parse($from)->endOfMonth()->toDateString());
        $query = WorkSchedule::query()->whereBetween('work_date', [$from, $until]);
        $options = [];
        if ($office) {
            $query->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee.position', fn ($p) => $p->where('department_id', $id)))
                ->when($filters['position_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('position_id', $id)))
                ->when($filters['q'] ?? null, fn ($q, $value) => $q->whereHas('employee', fn ($e) => $e
                    ->where(fn ($m) => $m->where('name', 'like', "%{$value}%")->orWhere('employee_number', 'like', "%{$value}%"))));
            foreach (['employee_id' => Employee::class, 'department_id' => Department::class, 'position_id' => Position::class,
                'work_shift_id' => WorkShift::class, 'work_location_id' => WorkLocation::class] as $key => $model) {
                $options[$key] = $model::orderBy('name')->pluck('name', 'id');
                if (isset($filters[$key]) && in_array($key, ['employee_id', 'work_shift_id', 'work_location_id'], true)) {
                    $query->where($key, $filters[$key]);
                }
            }
        } else {
            $query->where('employee_id', $request->user()->employee_id);
        }

        $summary = $overview->summary($query);
        $records = $overview->filter($query, $filters['status'] ?? '')
            ->with(['employee.position.department', 'attendance', 'approvedAbsences'])->withCount('corrections')
            ->orderByDesc('work_date')->orderBy('id')->paginate(15)->withQueryString();

        $prefix = $office ? 'office.attendance' : 'employee.attendance';

        return view('attendance.index', compact('office', 'prefix', 'filters', 'from', 'until', 'summary', 'records', 'options'));
    }

    public function show(Request $request, WorkSchedule $schedule)
    {
        $office = $request->routeIs('office.*');
        $this->authorizeSchedule($request, $schedule);
        $schedule->load(['employee.position.department', 'attendance.events', 'corrections.requester', 'corrections.reviewer']);
        $prefix = $office ? 'office.attendance' : 'employee.attendance';
        $canRequest = $schedule->is_working && $schedule->starts_at <= now(AttendanceSetting::ZONE)->toDateTimeString()
            && ! $schedule->corrections->contains('status', 'pending');

        return view('attendance.show', compact('schedule', 'office', 'prefix', 'canRequest'));
    }

    public function correction(AttendanceCorrectionRequest $request, WorkSchedule $schedule, AttendanceService $service)
    {
        $this->authorizeSchedule($request, $schedule);
        $service->requestCorrection($schedule, $request->user(), $request->validated());

        return back()->with('status', 'Koreksi diajukan untuk ditinjau.');
    }

    public function review(Request $request, WorkSchedule $schedule, int $correction, AttendanceService $service)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['required', 'string', 'max:500'],
        ]);
        $service->review($schedule, $correction, $request->user(), $data['decision'], $data['review_notes']);

        return back()->with('status', 'Keputusan koreksi tersimpan.');
    }

    private function authorizeSchedule(Request $request, WorkSchedule $schedule): void
    {
        abort_unless($request->routeIs('office.*') || $request->user()->employee_id === $schedule->employee_id, 404);
    }
}

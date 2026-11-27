<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\AttendanceSetting;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OfficeController extends Controller
{
    public function dashboard(\App\Services\AttendanceOverview $overview)
    {
        $today = now(AttendanceSetting::ZONE)->toDateString();
        $employeeCount = Employee::count();
        $distribution = Department::query()->leftJoin('positions', 'positions.department_id', '=', 'departments.id')
            ->leftJoin('employees', 'employees.position_id', '=', 'positions.id')
            ->selectRaw('departments.id, departments.name, count(employees.id) as employee_count')
            ->groupBy('departments.id', 'departments.name')->orderByDesc('employee_count')->orderBy('departments.name')->get();

        return view('office.dashboard', [
            'employeeCount' => $employeeCount,
            'activeEmployeeCount' => Employee::where('is_active', true)->count(),
            'departmentCount' => Department::where('is_active', true)->count(),
            'positionCount' => Position::where('is_active', true)
                ->whereHas('department', fn ($query) => $query->where('is_active', true))->count(),
            'distribution' => $distribution,
            'attendanceSummary' => $overview->summary(WorkSchedule::where('work_date', $today)),
            'latestAttendance' => \App\Models\AttendanceEvent::with('attendance.employee')->latest('event_at')->latest('id')->limit(5)->get(),
            'now' => now(AttendanceSetting::ZONE),
            'latestEmployees' => Employee::with('position.department')->latest('id')->limit(5)->get(),
            'shiftCount' => WorkShift::where('is_active', true)->count(),
            'todayScheduleCount' => WorkSchedule::where('work_date', $today)->where('is_working', true)->count(),
            'todayOffCount' => WorkSchedule::where('work_date', $today)->where('is_working', false)->count(),
        ]);
    }

    public function index(Request $request)
    {
        [$model, $label] = $this->resource($request);
        $section = $request->route('section');
        $search = trim($request->string('q')->limit(150)->toString());
        $status = $request->string('status')->toString();
        $department = $request->integer('department');
        $position = $request->integer('position');
        $query = $model::query()->orderBy('name')->orderBy('id');
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        if ($model === Employee::class) {
            $query->with('position.department')->withExists('account')
                ->when($department, fn ($q) => $q->whereHas('position', fn ($p) => $p->where('department_id', $department)))
                ->when($position, fn ($q) => $q->where('position_id', $position));
        } elseif ($model === Position::class) {
            $query->with('department');
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search, $model) {
                $query->where('name', 'like', "%{$search}%");

                if ($model === Employee::class) {
                    $query->orWhere('employee_number', 'like', "%{$search}%");
                }
            });
        }

        return view('office.index', [
            'section' => $section,
            'label' => $label,
            'search' => $search,
            'status' => $status,
            'department' => $department,
            'position' => $position,
            'departments' => $model === Employee::class ? Department::orderBy('name')->pluck('name', 'id') : [],
            'positions' => $model === Employee::class ? Position::orderBy('name')->pluck('name', 'id') : [],
            'records' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function form(Request $request)
    {
        [$model, $label] = $this->resource($request);
        $section = $request->route('section');
        $record = $this->record($request, $model);
        $options = match ($model) {
            Position::class => Department::where('is_active', true)
                ->orWhere('id', $record->department_id)->orderBy('name')->get(),
            Employee::class => Position::with('department')
                ->where(fn ($query) => $query->where('is_active', true)
                    ->whereHas('department', fn ($department) => $department->where('is_active', true)))
                ->orWhere('id', $record->position_id)->orderBy('name')->get(),
            default => collect(),
        };

        return view('office.form', compact('section', 'label', 'record', 'options'));
    }

    public function save(Request $request)
    {
        [$model, $label] = $this->resource($request);
        $record = $this->record($request, $model);
        $rules = [
            'name' => ['required', 'string', 'max:100', Rule::unique($record->getTable())->ignore($record)],
            'is_active' => ['required', 'boolean'],
        ];

        if ($model === Position::class) {
            $rules['department_id'] = [
                'required', 'integer',
                Rule::exists('departments', 'id')->where(fn ($query) => $query
                    ->where(fn ($department) => $department->where('is_active', true)
                        ->orWhere('id', $record->department_id))),
            ];
        }

        if ($model === Employee::class) {
            $rules['name'] = ['required', 'string', 'max:150'];
            $rules['employee_number'] = [
                'required', 'string', 'max:40', Rule::unique('employees')->ignore($record),
            ];
            $rules['position_id'] = [
                'required', 'integer',
                Rule::exists('positions', 'id')->where(fn ($query) => $query
                    ->where(fn ($position) => $position
                        ->where(fn ($active) => $active->where('is_active', true)
                            ->whereIn('department_id', Department::where('is_active', true)->select('id')))
                        ->orWhere('id', $record->position_id))),
            ];
            $rules['hired_on'] = ['nullable', 'date_format:Y-m-d'];
        }

        $data = $request->validate($rules, [
            'required' => ':Attribute wajib diisi.',
            'unique' => ':Attribute sudah digunakan.',
            'exists' => 'Pilih :attribute yang tersedia.',
            'integer' => 'Pilih :attribute yang valid.',
            'string' => ':Attribute harus berupa teks.',
            'max' => ':Attribute maksimal :max karakter.',
            'date_format' => 'Tanggal masuk kerja harus menggunakan format YYYY-MM-DD.',
            'boolean' => 'Pilih status yang valid.',
        ], [
            'name' => 'nama',
            'employee_number' => 'ID karyawan',
            'department_id' => 'bagian',
            'position_id' => 'jabatan',
            'is_active' => 'status',
        ]);

        DB::transaction(function () use ($request, $record, $data) {
            $target = $record->exists ? $record->newQuery()->lockForUpdate()->findOrFail($record->id) : $record;
            $target->fill($data)->save();

            if ($target instanceof Employee && $target->wasChanged('is_active')) {
                $account = $target->account()->lockForUpdate()->first();
                if ($account) {
                    $account->revokeSessions();
                    $account->save();
                }

                AuditLog::record($request->user(), $target->is_active ? 'employee.activated' : 'employee.deactivated', $target);
            }
        }, 3);

        return redirect()->route('office.'.$request->route('section').'.index')
            ->with('status', "{$label} berhasil disimpan.");
    }

    private function resource(Request $request): array
    {
        return match ($request->route('section')) {
            'departments' => [Department::class, 'Bagian'],
            'positions' => [Position::class, 'Jabatan'],
            'employees' => [Employee::class, 'Karyawan'],
        };
    }

    private function record(Request $request, string $model): Model
    {
        $id = $request->route('id');

        return $id === null ? new $model : $model::findOrFail($id);
    }
}

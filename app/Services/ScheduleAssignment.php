<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleAssignment
{
    public function assign(User $actor, array $data): int
    {
        $from = CarbonImmutable::parse($data['from'], AttendanceSetting::ZONE);
        $until = CarbonImmutable::parse($data['until'], AttendanceSetting::ZONE);
        if ($from->diffInDays($until) > 30) {
            throw ValidationException::withMessages(['until' => 'Pilih periode maksimal 31 hari.']);
        }

        return DB::transaction(function () use ($actor, $data, $from, $until) {
            $settings = AttendanceSetting::lockForUpdate()->findOrFail(1);
            $employees = Employee::where('is_active', true)
                ->when($data['scope'] === 'employee', fn ($q) => $q->whereKey($data['employee_id']))
                ->when($data['scope'] === 'position', fn ($q) => $q->where('position_id', $data['position_id']))
                ->when($data['scope'] === 'department', fn ($q) => $q->whereHas('position', fn ($p) => $p->where('department_id', $data['department_id'])))
                ->orderBy('id')->limit(201)->lockForUpdate()->get();
            if ($employees->isEmpty() || $employees->count() > 200) {
                throw ValidationException::withMessages(['scope' => 'Pilih kelompok dengan 1 sampai 200 karyawan aktif.']);
            }

            $shift = $location = null;
            if ($data['day_type'] !== 'off') {
                $shift = WorkShift::lockForUpdate()->findOrFail($data['work_shift_id'] ?? $settings->default_shift_id);
                $location = WorkLocation::lockForUpdate()->findOrFail($data['work_location_id']);
                if (! $shift->is_active || ! $location->is_active) {
                    throw ValidationException::withMessages(['work_location_id' => 'Shift dan lokasi harus aktif.']);
                }
            }

            $existing = WorkSchedule::whereIn('employee_id', $employees->modelKeys())
                ->whereBetween('work_date', [$from->subDay()->toDateString(), $until->addDay()->toDateString()])
                ->orderBy('id')->lockForUpdate()->get()->loadExists(['attendance','approvedAbsences'])->groupBy('employee_id');
            $count = 0;
            $last = null;

            foreach ($employees as $employee) {
                $current = $existing->get($employee->id, collect())->keyBy('work_date');
                $assignments = [];
                for ($date = $from; $date <= $until; $date = $date->addDay()) {
                    $key = $date->toDateString();
                    if ($current->get($key)?->attendance_exists || $current->get($key)?->approved_absences_exists) {
                        throw ValidationException::withMessages(['from' => "Jadwal pada $key sudah memiliki catatan kehadiran."]);
                    }
                    if ($current->has($key) && empty($data['replace'])) {
                        throw ValidationException::withMessages(['from' => "Jadwal sudah ada pada $key. Gunakan opsi ganti jika sesuai."]);
                    }

                    $working = $data['day_type'] === 'work' || ($data['day_type'] === 'default'
                        && in_array($date->dayOfWeekIso, $settings->working_days, true));
                    $assignments[$key] = $this->snapshot($actor, $date, $working, $shift, $location, $data['notes'] ?? null);
                }

                $timeline = $current->map(fn (WorkSchedule $schedule) => $schedule->getAttributes())
                    ->replace($assignments)->filter(fn (array $row) => $row['is_working'])->sortBy('starts_at');
                $end = null;
                foreach ($timeline as $row) {
                    if ($end !== null && $row['starts_at'] < $end) {
                        throw ValidationException::withMessages(['from' => 'Jam kerja bertabrakan dengan shift di tanggal yang berdekatan.']);
                    }
                    $end = $row['ends_at'];
                }

                foreach ($assignments as $key => $assignment) {
                    $record = $current->get($key) ?? new WorkSchedule(['employee_id' => $employee->id, 'work_date' => $key]);
                    if ($record->exists) {
                        $record->revisions()->create([
                            'changed_by' => $actor->id, 'previous_assignment' => $record->getAttributes(), 'created_at' => now(),
                        ]);
                    }
                    $record->fill($assignment)->save();
                    $last = $record;
                    $count++;
                }
            }

            AuditLog::record($actor, $count === 1 ? 'schedule.assigned' : 'schedule.batch_assigned', $last);

            return $count;
        }, 3);
    }

    private function snapshot(User $actor, CarbonImmutable $date, bool $working, ?WorkShift $shift, ?WorkLocation $location, ?string $notes): array
    {
        return [
            'updated_by' => $actor->id,
            'is_working' => $working,
            'work_shift_id' => $working ? $shift->id : null,
            'work_location_id' => $working ? $location->id : null,
            'starts_at' => $working ? $date->setTimeFromTimeString($shift->start_time)->toDateTimeString() : null,
            'ends_at' => $working ? $date->addDays((int) $shift->is_overnight)->setTimeFromTimeString($shift->end_time)->toDateTimeString() : null,
            'shift_snapshot' => $working ? $shift->only(['code', 'name', 'break_minutes', 'late_tolerance_minutes']) : null,
            'location_name' => $working ? $location->name : null,
            'notes' => $notes,
        ];
    }
}

<?php

namespace App\Services;

use App\Contracts\AttendanceVerification;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private AttendanceVerification $verification) {}

    public function punch(Employee $employee, ?User $actor, string $action, string $channel): Attendance
    {
        abort_unless(in_array($action, ['check_in', 'check_out'], true), 422);

        return DB::transaction(function () use ($employee, $actor, $action, $channel) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);
            $actor = $actor ? User::lockForUpdate()->findOrFail($actor->id) : null;
            abort_unless($employee->is_active && ($actor === null || ($actor->employee_id === $employee->id
                && $actor->role === 'employee' && $actor->canSignIn() && ! $actor->must_change_password)), 403);
            abort_unless($channel === 'mobile' && $actor !== null, 403);

            $method = $this->verification->verify($employee, $actor, $action, $channel);
            abort_if($method === null, 403, 'Absensi mandiri belum tersedia.');

            $settings = AttendanceSetting::findOrFail(1);
            abort_unless(in_array($channel, $settings->attendance_methods, true) && ! $settings->location_validation, 403);

            return $this->recordPunch($employee, $actor, $action, $channel, $method);
        }, 3);
    }

    public function simulate(Employee $employee, ?User $actor, ?\App\Models\KioskDevice $device, string $action): Attendance
    {
        abort_unless(app(AttendanceDemo::class)->enabled(), 404);
        abort_unless(in_array($action, ['check_in', 'check_out'], true), 422);

        return DB::transaction(function () use ($employee, $actor, $device, $action) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->is_active && ($actor !== null) !== ($device !== null), 403);

            if ($actor !== null) {
                $current = User::lockForUpdate()->findOrFail($actor->id);
                abort_unless($current->role === 'employee' && $current->employee_id === $employee->id
                    && $current->canSignIn() && ! $current->must_change_password, 403);

                return $this->recordPunch($employee, $current, $action, 'demo', null);
            }

            $current = \App\Models\KioskDevice::lockForUpdate()->findOrFail($device->id);
            abort_unless($current->is_active && $current->credential_hash && $current->location?->is_active
                && $current->credential_version === $device->credential_version, 403);

            return $this->recordPunch($employee, null, $action, 'demo', null, $current->work_location_id);
        }, 3);
    }

    private function recordPunch(Employee $employee, ?User $actor, string $action, string $channel, ?string $method, ?int $locationId = null): Attendance
    {
        $now = CarbonImmutable::now(AttendanceSetting::ZONE);
        $query = WorkSchedule::where('employee_id', $employee->id)->where('is_working', true);
        $eligible = (clone $query)->where('starts_at', '<=', $now->toDateTimeString());
        if ($action === 'check_in') {
            $eligible->where('ends_at', '>', $now->toDateTimeString());
        } else {
            $eligible->where('ends_at', '>=', $now->subHours(4)->toDateTimeString())
                ->whereHas('attendance', fn ($q) => $q->whereNull('check_out_at'));
        }
        $schedule = $eligible->latest('starts_at')->lockForUpdate()->first();
        if (! $schedule || ($locationId !== null && $schedule->work_location_id !== $locationId)) {
            $this->invalid('attendance', 'Tidak ada penugasan yang dapat diproses untuk tindakan ini.');
        }
        if ($action === 'check_in' && ! DB::table('work_locations')->where('id', $schedule->work_location_id)->where('is_active', true)->exists()) {
            $this->invalid('attendance', 'Lokasi penugasan tidak aktif.');
        }

        $attendance = $this->record($schedule);
        if ($schedule->approvedAbsences()->exists()) {
            $this->invalid('attendance', 'Ada izin, sakit, atau cuti yang disetujui untuk shift ini.');
        }
        $column = $action.'_at';
        if ($attendance->{$column} !== null || ($action === 'check_out' && $attendance->check_in_at === null)) {
            $this->invalid('attendance', 'Absensi sudah tercatat atau belum memiliki jam masuk.');
        }
        $before = $this->times($attendance);
        $attendance->{$column} = $now->utc()->toDateTimeString();
        $attendance->{$action.'_source'} = $channel;
        $this->persist($attendance, $before, $actor, $action, $channel, $method);

        return $attendance;
    }

    public function requestCorrection(WorkSchedule $schedule, User $actor, array $data): AttendanceCorrection
    {
        return DB::transaction(function () use ($schedule, $actor, $data) {
            $schedule = $this->lockSchedule($schedule);
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless($actor->canSignIn() && ! $actor->must_change_password && ($actor->can('access-office')
                || ($actor->role === 'employee' && $actor->employee_id === $schedule->employee_id)), 403);
            if (! $schedule->is_working || $schedule->starts_at > now(AttendanceSetting::ZONE)->toDateTimeString()) {
                $this->invalid('reason', 'Koreksi tersedia setelah jadwal kerja dimulai.');
            }
            if (AttendanceCorrection::where('pending_schedule_id', $schedule->id)->exists()) {
                $this->invalid('reason', 'Masih ada koreksi yang menunggu untuk jadwal ini.');
            }

            $attendance = $this->record($schedule);
            $correction = new AttendanceCorrection([
                'work_schedule_id' => $schedule->id, 'pending_schedule_id' => $schedule->id,
                'attendance_id' => $attendance->id, 'requested_by' => $actor->id, 'status' => 'pending',
                'correction_type' => $data['correction_type'], 'reason' => $data['reason'],
                'requested_check_in_at' => $this->utc($data['requested_check_in_at'] ?? null),
                'requested_check_out_at' => $this->utc($data['requested_check_out_at'] ?? null),
                'baseline' => $this->baseline($schedule, $attendance),
            ]);

            $this->applyProposal($attendance, $correction);
            $this->validateTimes($attendance);
            $correction->save();
            AuditLog::record($actor, 'attendance.correction_requested', $correction);

            return $correction;
        }, 3);
    }

    public function review(WorkSchedule $schedule, int $id, User $actor, string $decision, string $notes): void
    {
        DB::transaction(function () use ($schedule, $id, $actor, $decision, $notes) {
            $schedule = $this->lockSchedule($schedule);
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('review-attendance');
            abort_unless($actor->canSignIn() && ! $actor->must_change_password, 403);

            $correction = AttendanceCorrection::where('work_schedule_id', $schedule->id)->lockForUpdate()->findOrFail($id);
            abort_if($actor->id === $correction->requested_by, 403, 'Pengaju dan peninjau harus berbeda.');
            if ($correction->status !== 'pending') {
                $this->invalid('decision', 'Permohonan sudah ditinjau.');
            }
            abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);

            if ($decision === 'approved') {
                if ($schedule->approvedAbsences()->exists()) {
                    $this->invalid('decision', 'Batalkan pengajuan ketidakhadiran terlebih dahulu untuk menyetujui koreksi.');
                }
                $attendance = $this->record($schedule);
                if (! $schedule->is_working || $correction->baseline !== $this->baseline($schedule, $attendance)) {
                    $this->invalid('decision', 'Jadwal atau kehadiran berubah. Tolak permohonan ini sebelum membuat permohonan baru.');
                }
                $before = $this->times($attendance);
                $this->applyProposal($attendance, $correction);
                $this->persist($attendance, $before, $actor, 'correction_approved', 'manual_correction', null);
                $correction->attendance_id = $attendance->id;
            }

            $correction->fill([
                'status' => $decision, 'pending_schedule_id' => null, 'reviewed_by' => $actor->id,
                'reviewed_at' => now('UTC')->toDateTimeString(), 'review_notes' => $notes,
            ])->save();
            AuditLog::record($actor, 'attendance.correction_'.$decision, $correction);
        }, 3);
    }

    private function lockSchedule(WorkSchedule $schedule): WorkSchedule
    {
        Employee::lockForUpdate()->findOrFail($schedule->employee_id);

        return WorkSchedule::lockForUpdate()->findOrFail($schedule->id);
    }

    private function record(WorkSchedule $schedule): Attendance
    {
        return Attendance::where('work_schedule_id', $schedule->id)->lockForUpdate()->first() ?? new Attendance([
            'employee_id' => $schedule->employee_id, 'work_schedule_id' => $schedule->id, 'work_date' => $schedule->work_date,
            'scheduled_start_at' => $this->utc($schedule->starts_at), 'scheduled_end_at' => $this->utc($schedule->ends_at),
            'late_tolerance_minutes' => $schedule->shift_snapshot['late_tolerance_minutes'] ?? 0,
            'break_minutes' => $schedule->shift_snapshot['break_minutes'] ?? 0,
        ]);
    }

    private function applyProposal(Attendance $attendance, AttendanceCorrection $correction): void
    {
        foreach (['check_in', 'check_out'] as $field) {
            if ($correction->{'requested_'.$field.'_at'} !== null) {
                $attendance->{$field.'_at'} = $correction->{'requested_'.$field.'_at'};
                $attendance->{$field.'_source'} = 'manual_correction';
            }
        }
    }

    private function validateTimes(Attendance $attendance): void
    {
        if (! $attendance->check_in_at || ($attendance->check_out_at && $attendance->check_out_at < $attendance->check_in_at)) {
            $this->invalid('requested_check_in_at', 'Jam masuk wajib ada dan tidak boleh melewati jam pulang.');
        }
        $start = CarbonImmutable::parse($attendance->scheduled_start_at, 'UTC');
        $end = CarbonImmutable::parse($attendance->scheduled_end_at, 'UTC');
        foreach (['check_in_at', 'check_out_at'] as $field) {
            if ($attendance->{$field} && ($attendance->{$field} > now('UTC')->toDateTimeString()
                || $attendance->{$field} < $start->subHours(4)->toDateTimeString()
                || $attendance->{$field} > $end->addHours(4)->toDateTimeString())) {
                $this->invalid('requested_'.$field, 'Gunakan waktu aktual dalam rentang empat jam dari awal atau akhir jadwal.');
            }
        }
    }

    private function persist(Attendance $attendance, array $before, ?User $actor, string $event, string $source, ?string $method): void
    {
        $this->validateTimes($attendance);
        $start = CarbonImmutable::parse($attendance->scheduled_start_at, 'UTC');
        $timeIn = CarbonImmutable::parse($attendance->check_in_at, 'UTC');
        $attendance->late_minutes = $timeIn->gt($start->addMinutes($attendance->late_tolerance_minutes))
            ? (int) ceil($start->diffInMinutes($timeIn)) : 0;
        $attendance->early_leave_minutes = $attendance->check_out_at ? (int) max(0, ceil(
            CarbonImmutable::parse($attendance->check_out_at, 'UTC')->diffInMinutes(CarbonImmutable::parse($attendance->scheduled_end_at, 'UTC'))
        )) : 0;
        $attendance->save();
        $attendance->events()->create([
            'actor_id' => $actor?->id, 'event_type' => $event, 'event_at' => now('UTC')->toDateTimeString(),
            'source' => $source, 'verification_method' => $method,
            'changes' => ['before' => $before, 'after' => $this->times($attendance)],
        ]);
    }

    private function times(Attendance $attendance): array
    {
        return $attendance->only(['check_in_at', 'check_out_at', 'check_in_source', 'check_out_source']);
    }

    private function baseline(WorkSchedule $schedule, Attendance $attendance): string
    {
        return hash('sha256', json_encode([$schedule->getAttributes(), $this->times($attendance)], JSON_THROW_ON_ERROR));
    }

    private function utc(?string $local): ?string
    {
        return $local === null ? null : CarbonImmutable::parse($local, AttendanceSetting::ZONE)->utc()->toDateTimeString();
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}

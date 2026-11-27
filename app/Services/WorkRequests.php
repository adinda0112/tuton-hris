<?php
namespace App\Services;

use App\Models\{AuditLog, Employee, User, WorkRequest, WorkRequestType, WorkSchedule};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkRequests {
    public function canReview(User $actor): bool {
        return $actor->role === 'owner' || ($actor->role === 'office'
            && DB::table('work_request_reviewers')->where('user_id', $actor->id)->exists());
    }

    public function balance(int $employee, int $year): array {
        $remaining = (int) DB::table('leave_ledger')->where('employee_id', $employee)->where('year', $year)->sum('days');
        $reserved = (int) WorkRequest::where('employee_id', $employee)->where('status', 'pending')
            ->where('uses_balance', true)->whereYear('from', $year)->sum('days');

        return compact('remaining','reserved');
    }

    public function submit(Employee $employee, User $actor, array $data, ?string $attachment): WorkRequest {
        return DB::transaction(function () use ($employee, $actor, $data, $attachment) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->is_active, 403);
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless($actor->canSignIn() && !$actor->must_change_password
                && ($actor->can('access-office') || ($actor->role === 'employee'
                    && (int) $actor->employee_id === (int) $employee->id)),403);
            $type = WorkRequestType::lockForUpdate()->findOrFail($data['type']);
            $from = CarbonImmutable::parse($data['from'], 'Asia/Jakarta');
            $until = CarbonImmutable::parse($data['until'], 'Asia/Jakarta');
            if (!$type->active || ($type->attachment_required && !$attachment)) $this->invalid('Jenis tidak aktif atau lampiran wajib belum tersedia.');
            if (!$type->retroactive && $from->isBefore(now('Asia/Jakarta')->startOfDay())) $this->invalid('Jenis ini tidak menerima pengajuan retroaktif.');
            if ($from->diffInDays($until) > 92 || ($type->uses_balance && $from->year !== $until->year)) $this->invalid('Rentang terlalu panjang atau saldo melintasi tahun.');
            $schedules = WorkSchedule::where('employee_id',$employee->id)->where('is_working',true)
                ->whereBetween('work_date',[$data['from'],$data['until']])->lockForUpdate()->get();
            if ($schedules->isEmpty()) $this->invalid('Tidak ada shift kerja dalam rentang pengajuan.');
            $start = $end = $minutes = null;
            if ($type->category === 'overtime') {
                if ($from != $until || empty($data['start']) || empty($data['end'])) $this->invalid('Pilih satu tanggal shift dan jam lembur.');
                $start = CarbonImmutable::parse($data['start'],'Asia/Jakarta');
                $end = CarbonImmutable::parse($data['end'],'Asia/Jakarta');
                $shift = $schedules->first();
                $shiftStart = CarbonImmutable::parse($shift->starts_at,'Asia/Jakarta');
                $shiftEnd = CarbonImmutable::parse($shift->ends_at,'Asia/Jakarta');
                $minutes = (int) $start->diffInMinutes($end);
                if ($minutes <= 0 || $minutes > 720 || $start->lt($shiftStart->subHours(12)) || $end->gt($shiftEnd->addHours(12))
                    || WorkSchedule::where('employee_id',$employee->id)->where('is_working',true)
                        ->where('starts_at','<',$end->toDateTimeString())->where('ends_at','>',$start->toDateTimeString())->exists()) {
                    $this->invalid('Lembur harus dekat dengan shift, berdurasi positif, serta di luar seluruh shift kerja.');
                }
            }
            $overlap = WorkRequest::where('employee_id',$employee->id)->whereIn('status',['pending','approved'])
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('from','<=',$data['until'])->where('until','>=',$data['from']))
                    ->when($start, fn ($q) => $q->orWhere(fn ($q) => $q->where('starts_at','<',$end->utc())->where('ends_at','>',$start->utc()))));
            if ($overlap->exists()) $this->invalid('Ada pengajuan aktif yang bertabrakan.');
            if ($type->uses_balance) {
                $balance = $this->balance($employee->id,$from->year);
                if ($balance['remaining'] - $balance['reserved'] < $schedules->count()) $this->invalid('Saldo tersedia tidak mencukupi.');
            }

            $request = WorkRequest::create([
                'employee_id'=>$employee->id,'requested_by'=>$actor->id,'work_request_type_id'=>$type->id,
                'category'=>$type->category,'uses_balance'=>$type->uses_balance,
                'from'=>$data['from'],'until'=>$data['until'],'days'=>$schedules->count(),
                'reason'=>$data['reason'],'attachment'=>$attachment,'starts_at'=>$start?->utc(),'ends_at'=>$end?->utc(),'minutes'=>$minutes,
            ]);
            foreach ($schedules as $schedule) $request->schedules()->attach($schedule->id,['snapshot'=>$this->snapshot($schedule)]);
            AuditLog::record($actor,'work_request.submitted',$request);
            return $request;
        }, 3);
    }

    public function decide(WorkRequest $record, User $actor, string $decision, string $notes, ?int $minutes): void {
        DB::transaction(function () use ($record,$actor,$decision,$notes,$minutes) {
            Employee::lockForUpdate()->findOrFail($record->employee_id);
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless($actor->canSignIn() && !$actor->must_change_password,403);
            $record = WorkRequest::lockForUpdate()->findOrFail($record->id);
            $previous = $record->status;
            $reviewer = $this->canReview($actor) && $actor->id !== $record->requested_by && (int) $actor->employee_id !== (int) $record->employee_id;
            if ($decision === 'cancelled') {
                abort_unless(($previous === 'pending' && $actor->id === $record->requested_by)
                    || ($previous === 'approved' && $reviewer),403);
            } else {
                abort_unless($reviewer,403);
                if ($previous !== 'pending') $this->invalid('Keputusan sudah tercatat.');
            }
            if ($decision === 'approved') {
                foreach ($record->schedules()->lockForUpdate()->get() as $schedule) {
                    if ($this->snapshot($schedule) !== $schedule->pivot->snapshot) $this->invalid('Jadwal telah berubah. Ajukan ulang.');
                    if ($record->category !== 'overtime' && $schedule->attendance()->exists()) $this->invalid('Ada kehadiran aktual. Tinjau konflik sebelum menyetujui.');
                }
                if ($record->category === 'overtime' && (!$minutes || $minutes > $record->minutes)) $this->invalid('Menit disetujui harus positif dan tidak melebihi pengajuan.');
            }
            if ($record->uses_balance && ($decision === 'approved' || $previous === 'approved')) {
                $year = (int) substr($record->from,0,4);
                if ($decision === 'approved' && $this->balance($record->employee_id,$year)['remaining'] < $record->days) $this->invalid('Saldo tidak mencukupi.');
                DB::table('leave_ledger')->insert([
                    'employee_id'=>$record->employee_id,'user_id'=>$actor->id,'work_request_id'=>$record->id,
                    'year'=>$year,'days'=>$decision === 'approved' ? -$record->days : $record->days,
                    'kind'=>$decision === 'approved' ? 'use' : 'refund','created_at'=>now(),'updated_at'=>now(),
                ]);
            }
            $record->update(['status'=>$decision,'approved_minutes'=>$decision === 'approved' && $record->category === 'overtime' ? $minutes : null]);
            DB::table('work_request_reviews')->insert(['work_request_id'=>$record->id,'user_id'=>$actor->id,'previous'=>$previous,
                'status'=>$decision,'notes'=>$notes,'created_at'=>now(),'updated_at'=>now()]);
            AuditLog::record($actor,'work_request.'.$decision,$record);
        },3);
    }

    private function snapshot(WorkSchedule $schedule): string {
        return hash('sha256',json_encode($schedule->getAttributes(),JSON_THROW_ON_ERROR));
    }

    private function invalid(string $message): never {
        throw ValidationException::withMessages(['request'=>$message]);
    }
}
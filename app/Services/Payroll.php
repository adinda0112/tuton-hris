<?php

namespace App\Services;

use App\Models\{Employee, User};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class Payroll
{
    public function period(int $id, bool $lock = false): object
    {
        $period = DB::table('payroll_periods')->when($lock, fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($period && (bool) $period->simulation === app(AttendanceDemo::class)->enabled(), 404);

        return $period;
    }

    public function actor(User $actor): User
    {
        $current = User::lockForUpdate()->findOrFail($actor->id);
        abort_unless($current->canSignIn() && !$current->must_change_password && $current->session_version === $actor->session_version, 403);
        Gate::forUser($current)->authorize('access-payroll');

        return $current;
    }

    public function create(User $actor, array $data): int
    {
        return DB::transaction(function () use ($actor,$data) {
            $actor = $this->actor($actor);
            $ids = $data['employees'];
            $employees = Employee::whereIn('id',$ids)->where('is_active',true)->orderBy('id')->lockForUpdate()->get();
            if ($employees->count() !== count($ids)) $this->invalid('Pilih karyawan aktif.');
            $overlap = DB::table('payroll_entries')->join('payroll_periods','payroll_period_id','=','payroll_periods.id')
                ->whereIn('employee_id',$ids)->where('status','!=','cancelled')
                ->where('starts_on','<=',$data['ends_on'])->where('ends_on','>=',$data['starts_on'])
                ->select('payroll_entries.id')->lockForUpdate()->first();
            if ($overlap) $this->invalid('Periode bertabrakan untuk karyawan yang dipilih.');
            unset($data['employees']);
            $id = DB::table('payroll_periods')->insertGetId($data+[
                'created_by'=>$actor->id,'simulation'=>app(AttendanceDemo::class)->enabled(),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            foreach ($employees as $employee) DB::table('payroll_entries')->insert([
                'payroll_period_id'=>$id,'employee_id'=>$employee->id,'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->contribute($id,$actor->id);
            $this->audit($actor,$id,'created');

            return $id;
        },3);
    }

    public function change(User $actor, int $id, string $action, array $data): void
    {
        DB::transaction(function () use ($actor,$id,$action,$data) {
            $actor = $this->actor($actor);
            $period = $this->period($id,true);
            $mutable = in_array($period->status,['draft','calculated','review'],true);
            if ($action === 'calculate' && $mutable) {
                foreach (DB::table('payroll_entries')->where('payroll_period_id',$id)->orderBy('employee_id')->get() as $entry) {
                    DB::table('payroll_entries')->where('id',$entry->id)->update($this->calculate($actor,$period,$entry));
                }
                $this->contribute($id,$actor->id);
                $this->set($id,['status'=>'calculated']);
            } elseif ($action === 'review' && $period->status === 'calculated') {
                $this->set($id,['status'=>'review']);
            } elseif ($action === 'finalize' && $period->status === 'review') {
                if (!app(AttendanceDemo::class)->enabled()) $this->invalid('Finalisasi operasional terkunci sampai kebijakan wajib disahkan.');
                if (DB::table('payroll_contributors')->where('payroll_period_id',$id)->where('user_id',$actor->id)->exists()) {
                    $this->invalid('Finalisasi membutuhkan office payroll lain yang tidak mengubah periode.');
                }
                foreach (DB::table('payroll_entries')->where('payroll_period_id',$id)->orderBy('employee_id')->get() as $entry) {
                    $fresh = $this->calculate($actor,$period,$entry);
                    $stored = json_decode($entry->snapshot ?? '{}',true);
                    $snapshot = json_decode($fresh['snapshot'],true);
                    if (collect($snapshot['lines'])->contains(fn ($line) => (int)$line['user_id'] === $actor->id)) {
                        $this->invalid('Peninjau tidak boleh membuat konfigurasi atau penyesuaian yang dipakai.');
                    }
                    if ($snapshot != $stored || $snapshot['warnings']) $this->invalid('Sumber berubah atau ada masalah wajib. Tinjau dan hitung ulang.');
                }
                $this->set($id,['status'=>'final','reviewed_by'=>$actor->id,'finalized_at'=>now()]);
            } elseif ($action === 'pay' && $period->status === 'final' && app(AttendanceDemo::class)->enabled()) {
                $this->set($id,['status'=>'paid','paid_at'=>now(),'payment_reference'=>$data['reference']]);
            } elseif ($action === 'cancel' && $mutable) {
                $this->set($id,['status'=>'cancelled']);
            } else {
                $this->invalid('Tindakan tidak tersedia untuk status periode ini.');
            }
            $this->audit($actor,$id,$action);
        },3);
    }

    public function adjust(User $actor, int $id, array $data): void
    {
        DB::transaction(function () use ($actor,$id,$data) {
            $actor = $this->actor($actor);
            $period = $this->period($id,true);
            if (!in_array($period->status,['draft','calculated','review'],true)) $this->invalid('Periode tidak dapat diubah.');
            $entry = DB::table('payroll_entries')->where('payroll_period_id',$id)->find($data['entry_id']);
            abort_unless($entry,404);
            $component = DB::table('salary_components')->where('active',true)->where('method','manual')->find($data['component_id']);
            if (!$component) $this->invalid('Pilih komponen manual aktif.');
            DB::table('payroll_adjustments')->updateOrInsert(
                ['payroll_entry_id'=>$entry->id,'salary_component_id'=>$component->id],
                ['user_id'=>$actor->id,'amount'=>$data['amount'],'reason'=>$data['reason'],'created_at'=>now(),'updated_at'=>now()],
            );
            $this->contribute($id,$actor->id);
            $this->set($id,['status'=>'draft']);
            $this->audit($actor,$id,'adjusted');
        },3);
    }

    private function calculate(User $actor, object $period, object $entry): array
    {
        $employee = Employee::with('position.department')->lockForUpdate()->findOrFail($entry->employee_id);
        $stats = app(PayrollAttendanceSummary::class)->forEmployee($actor,$employee->id,$period->starts_on,$period->ends_on);
        $rates = DB::table('salary_rates as r')->join('salary_components as c','c.id','=','r.salary_component_id')
            ->where('r.employee_id',$employee->id)->where('r.effective','<=',$period->starts_on)
            ->where('c.active',true)->where('c.method','fixed')->orderByDesc('r.effective')->orderByDesc('r.id')
            ->get(['r.id','c.code','c.name','c.category','r.amount','r.effective','r.user_id'])->unique('code')->sortBy('code');
        $manual = DB::table('payroll_adjustments as a')->join('salary_components as c','c.id','=','a.salary_component_id')
            ->where('a.payroll_entry_id',$entry->id)->where('c.active',true)->where('c.method','manual')
            ->orderBy('c.code')->get(['a.id','c.code','c.name','c.category','a.amount','a.reason','a.user_id']);
        $lines = [];
        $gross = $deductions = 0;
        $warnings = [];
        if (!$rates->contains(fn ($r) => $r->category === 'earning' && (int) $r->amount > 0)) $warnings[] = 'Konfigurasi pendapatan tetap belum tersedia.';
        if ($stats['incomplete'] || $stats['waiting'] || $stats['upcoming'] || $stats['pending_requests'] || $stats['conflicts']) $warnings[] = 'Kehadiran atau pengajuan memerlukan pemeriksaan.';
        if (!$period->simulation && $stats['demo_records']) $warnings[] = 'Data simulasi terdeteksi dalam periode operasional.';
        foreach ([$rates,$manual] as $group) {
            foreach ($group as $line) {
                $lines[] = (array) $line;
                if ($line->category === 'earning') $gross += (int)$line->amount;
                else $deductions += (int)$line->amount;
            }
        }
        if ($deductions > $gross) $warnings[] = 'Potongan melebihi bruto.';
        $snapshot = json_encode([
            'version'=>1,'employee'=>$employee->name,'number'=>$employee->employee_number,
            'position'=>$employee->position?->name,'department'=>$employee->position?->department?->name,
            'attendance'=>$stats,'lines'=>$lines,'warnings'=>$warnings,
        ],JSON_THROW_ON_ERROR);

        return ['gross'=>$gross,'deductions'=>$deductions,'net'=>max(0,$gross-$deductions),'snapshot'=>$snapshot,'updated_at'=>now()];
    }

    public function audit(User $actor, int $id, string $action, string $target = 'payroll_period'): void
    {
        DB::table('audit_logs')->insert(['actor_id'=>$actor->id,'activity'=>'payroll.'.$action,
            'target_type'=>$target,'target_id'=>$id,'occurred_at'=>now()]);
    }

    private function contribute(int $id, int $user): void
    {
        DB::table('payroll_contributors')->insertOrIgnore(['payroll_period_id'=>$id,'user_id'=>$user]);
    }

    private function set(int $id,array $fields): void
    {
        DB::table('payroll_periods')->where('id',$id)->update($fields+['updated_at'=>now()]);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['payroll'=>$message]);
    }
}
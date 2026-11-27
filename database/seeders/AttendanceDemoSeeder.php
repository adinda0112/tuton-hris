<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSetting;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\AttendanceDemo;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = getenv('TUTON_DEMO_PASSWORD');
        if (! app(AttendanceDemo::class)->enabled() || ! is_string($password) || strlen($password) < 16 || strlen($password) > 72) {
            throw new RuntimeException('Gunakan SQLite demo terpisah, aktifkan konfigurasi simulasi, dan masukkan sandi demo 16–72 byte.');
        }

        DB::transaction(function () use ($password) {
            $this->call(OrganizationSeeder::class);
            $location = WorkLocation::firstOrCreate(['code' => 'DEMO-GDG'], [
                'name' => 'Gudang Simulasi', 'location_type' => 'warehouse',
            ]);
            WorkShift::firstOrCreate(['code' => 'DEMO-MLM'], [
                'name' => 'Malam Simulasi', 'start_time' => '22:00:00', 'end_time' => '06:00:00',
                'break_minutes' => 45, 'late_tolerance_minutes' => 10, 'is_overnight' => true,
            ]);
            $shift = WorkShift::where('code', 'REG')->firstOrFail();
            $office = $this->account('owner', 'Owner Simulasi', $password);
            foreach ([
                'SIM-IZIN'=>['permission','Izin pribadi'], 'SIM-SAKIT'=>['sick','Sakit'],
                'SIM-CUTI'=>['leave','Cuti tahunan'], 'SIM-KHUSUS'=>['leave','Cuti khusus'],
                'SIM-KELUARGA'=>['permission','Izin keluarga'], 'SIM-LEMBUR'=>['overtime','Lembur'],
            ] as $code=>[$category,$name]) {
                \App\Models\WorkRequestType::firstOrCreate(['code'=>$code],[
                    'name'=>$name, 'category'=>$category, 'uses_balance'=>$code==='SIM-CUTI',
                    'retroactive'=>true, 'terms'=>'SIMULASI · Bukan kebijakan perusahaan.',
                ]);
            }
            $requester = $this->account('office', 'Office Simulasi', $password);
            $workDate = CarbonImmutable::now(AttendanceSetting::ZONE)->subDay()->startOfDay();

            foreach (Position::orderBy('id')->limit(10)->get() as $index => $position) {
                $employee = Employee::firstOrCreate(['employee_number' => sprintf('DEMO-%03d', $index + 1)], [
                    'name' => 'Karyawan Simulasi '.sprintf('%02d', $index + 1), 'position_id' => $position->id, 'is_active' => $index !== 9,
                ]);
                if ($index === 0) {
                    DB::table('leave_ledger')->updateOrInsert([
                        'employee_id'=>$employee->id,'year'=>now('Asia/Jakarta')->year,
                        'kind'=>'demo_opening',
                    ],[
                        'user_id'=>$office->id,'days'=>12,'notes'=>'SIMULASI · Contoh saldo awal',
                        'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
                if ($index === 0) {
                    $this->account('employee', $employee->name, $password, $employee);
                }
                if (! $employee->is_active) {
                    continue;
                }
                $schedule = $this->schedule($employee, $office, $shift, $location, $workDate, $index !== 4);
                $this->schedule($employee, $office, $shift, $location, $workDate->addDay(), $index !== 4);
                if ($index < 3) {
                    $this->seedRecord($schedule, $workDate, $index);
                }
                if ($index === 3 && ! AttendanceCorrection::where('work_schedule_id', $schedule->id)->exists()) {
                    app(AttendanceService::class)->requestCorrection($schedule, $requester, [
                        'correction_type' => 'check_in', 'requested_check_in_at' => $workDate->setTime(8, 3)->format('Y-m-d\TH:i'),
                        'reason' => 'SIMULASI: perangkat tidak dapat digunakan.',
                    ]);
                }
            }
        });
    }

    private function account(string $role, string $name, string $password, ?Employee $employee = null): User
    {
        $account = User::firstOrNew(['email' => $role.'@demo.tuton.test']);
        if (! $account->exists) {
            $account->forceFill([
                'name' => $name, 'role' => $role, 'employee_id' => $employee?->id,
                'password' => $password, 'email_verified_at' => now(),
            ])->save();
        }

        return $account;
    }

    private function schedule(Employee $employee, User $actor, WorkShift $shift, WorkLocation $location, CarbonImmutable $date, bool $working): WorkSchedule
    {
        return WorkSchedule::firstOrCreate(['employee_id' => $employee->id, 'work_date' => $date->toDateString()], [
            'updated_by' => $actor->id, 'is_working' => $working,
            'work_shift_id' => $working ? $shift->id : null, 'work_location_id' => $working ? $location->id : null,
            'starts_at' => $working ? $date->setTime(8, 0)->toDateTimeString() : null,
            'ends_at' => $working ? $date->setTime(17, 0)->toDateTimeString() : null,
            'shift_snapshot' => $working ? $shift->only(['name', 'code', 'break_minutes', 'late_tolerance_minutes']) : null,
            'location_name' => $working ? $location->name : null, 'notes' => 'SIMULASI',
        ]);
    }

    private function seedRecord(WorkSchedule $schedule, CarbonImmutable $date, int $index): void
    {
        $record = Attendance::firstOrCreate(['work_schedule_id' => $schedule->id], [
            'employee_id' => $schedule->employee_id, 'work_date' => $schedule->work_date,
            'scheduled_start_at' => $date->setTime(8, 0)->utc()->toDateTimeString(),
            'scheduled_end_at' => $date->setTime(17, 0)->utc()->toDateTimeString(),
            'check_in_at' => $date->setTime(8, $index === 1 ? 24 : 0)->utc()->toDateTimeString(),
            'check_out_at' => $index < 2 ? $date->setTime(17, 0)->utc()->toDateTimeString() : null,
            'check_in_source' => 'demo', 'check_out_source' => $index < 2 ? 'demo' : null,
            'late_minutes' => $index === 1 ? 24 : 0, 'break_minutes' => 60, 'late_tolerance_minutes' => 15,
        ]);
        if ($record->wasRecentlyCreated) {
            $record->events()->create(['event_type' => 'demo_seeded', 'event_at' => $record->check_in_at, 'source' => 'demo']);
        }
    }
}

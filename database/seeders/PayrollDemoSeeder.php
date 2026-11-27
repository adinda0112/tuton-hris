<?php

namespace Database\Seeders;

use App\Models\{Employee, User};
use App\Services\{AttendanceDemo, Payroll};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};

class PayrollDemoSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(app(AttendanceDemo::class)->enabled(), \RuntimeException::class, 'Gunakan database demo terisolasi.');
        $secret = getenv('TUTON_DEMO_PASSWORD');
        throw_unless(is_string($secret) && strlen($secret) >= 16 && strlen($secret) <= 72, \RuntimeException::class, 'Atur sandi demo 16–72 byte.');
        DB::transaction(function () use ($secret) {
            $people = Employee::whereIn('employee_number',['DEMO-001','DEMO-007','DEMO-008','DEMO-009'])->pluck('id','employee_number');
            throw_unless($people->count() === 4, \RuntimeException::class, 'Jalankan AttendanceDemoSeeder terlebih dahulu.');
            $maker = $this->account('payroll-maker',$secret);
            $reviewer = $this->account('payroll-reviewer',$secret);
            foreach ([['SIM-BASE','Gaji pokok simulasi','fixed'],['SIM-TUNJ','Tunjangan simulasi','fixed'],['SIM-BONUS','Komisi simulasi','manual']] as [$code,$name,$method]) {
                DB::table('salary_components')->insertOrIgnore(['code'=>$code,'name'=>$name,'method'=>$method,
                    'category'=>'earning','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
            }
            $service = app(Payroll::class);
            foreach (['Demo draft'=>'draft','Demo review'=>'review','Demo final'=>'final'] as $name=>$status) {
                if (DB::table('payroll_periods')->where('name',$name)->exists()) continue;
                $person = $people[match($status){'draft'=>'DEMO-009','review'=>'DEMO-008',default=>'DEMO-007'}];
                $ids = $status === 'draft' ? [$person,$people['DEMO-001']] : [$person];
                if ($status !== 'draft') {
                    foreach (['SIM-BASE'=>4500000,'SIM-TUNJ'=>250000] as $code=>$amount) {
                        DB::table('salary_rates')->insertOrIgnore(['employee_id'=>$person,
                            'salary_component_id'=>DB::table('salary_components')->where('code',$code)->value('id'),
                            'user_id'=>$maker->id,'effective'=>'2020-01-01','amount'=>$amount,'reason'=>'SIMULASI',
                            'created_at'=>now(),'updated_at'=>now()]);
                    }
                }
                $date = now('Asia/Jakarta')->startOfMonth()->subMonth();
                $id = $service->create($maker,['name'=>$name,'starts_on'=>$date->toDateString(),
                    'ends_on'=>$date->copy()->endOfMonth()->toDateString(),'employees'=>$ids]);
                if ($status === 'draft') continue;
                $service->adjust($maker,$id,[
                    'entry_id'=>DB::table('payroll_entries')->where('payroll_period_id',$id)->value('id'),
                    'component_id'=>DB::table('salary_components')->where('code','SIM-BONUS')->value('id'),
                    'amount'=>100000,'reason'=>'Komisi sintetis',
                ]);
                $service->change($maker,$id,'calculate',[]);
                $service->change($maker,$id,'review',[]);
                if ($status === 'final') $service->change($reviewer,$id,'finalize',[]);
            }
        });
    }

    private function account(string $name, string $secret): User
    {
        $user = User::firstOrNew(['email'=>$name.'@demo.tuton.test']);
        if (!$user->exists) {
            $user->forceFill(['name'=>$name,'password'=>Hash::make($secret),'role'=>'office','can_access_payroll'=>true])->save();
        }
        return $user;
    }
}
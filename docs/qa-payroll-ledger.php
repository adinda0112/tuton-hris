<?php
// Run only against a dedicated payroll integration schema.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Department, Employee, Position, User, WorkLocation, WorkRequest, WorkRequestType, WorkShift};
use App\Services\{ScheduleAssignment, WorkRequests};
use Illuminate\Support\Facades\DB;

$name = DB::connection()->getDatabaseName();
if (!app()->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
    || !preg_match('/^tuton_hris_test_payroll_final_[a-f0-9]{8}$/D',$name)
    || DB::selectOne('SELECT DATABASE() db')->db !== $name) exit(10);
$service = app(WorkRequests::class);
$mode = $argv[1] ?? '';
if ($mode === 'setup') {
    $department = Department::create(['name'=>'Ledger concurrency QA']);
    $position = Position::create(['name'=>'QA','department_id'=>$department->id]);
    $employee = Employee::create(['name'=>'QA synthetic','employee_number'=>'QA-LEDGER','position_id'=>$position->id]);
    $owner = User::factory()->create(['role'=>'owner','email'=>'ledger-owner@demo.tuton.test']);
    User::factory()->create(['role'=>'employee','employee_id'=>$employee->id,'email'=>'ledger-employee@demo.tuton.test']);
    $location = WorkLocation::create(['code'=>'QA-LEDGER','name'=>'QA','location_type'=>'office']);
    app(ScheduleAssignment::class)->assign($owner, ['scope'=>'employee','employee_id'=>$employee->id,
        'from'=>'2027-01-08','until'=>'2027-01-09','day_type'=>'work','work_shift_id'=>WorkShift::where('code','REG')->value('id'),
        'work_location_id'=>$location->id]);
    WorkRequestType::create(['code'=>'QA-LEDGER','name'=>'QA leave','category'=>'leave','uses_balance'=>true,'retroactive'=>true]);
    DB::table('leave_ledger')->insert(['employee_id'=>$employee->id,'year'=>2027,'user_id'=>$owner->id,'days'=>1,'kind'=>'adjustment','created_at'=>now(),'updated_at'=>now()]);
    exit(0);
}
$employee = Employee::where('employee_number','QA-LEDGER')->firstOrFail();
$type = WorkRequestType::where('code','QA-LEDGER')->firstOrFail();
$owner = User::where('email','ledger-owner@demo.tuton.test')->firstOrFail();
if (str_starts_with($mode,'payroll-')) {
    $payroll = app(\App\Services\Payroll::class);
    app()->instance(\App\Services\AttendanceDemo::class,new class extends \App\Services\AttendanceDemo {
        public function enabled(): bool { return true; }
    });
    if ($mode === 'payroll-setup') {
        foreach (['maker','review-one','review-two'] as $key) {
            User::factory()->create(['role'=>'office','can_access_payroll'=>true,'email'=>$key.'@payroll-qa.test']);
        }
        $author = User::where('email','maker@payroll-qa.test')->firstOrFail();
        $component = DB::table('salary_components')->insertGetId([
            'code'=>'QA-BASE','name'=>'Synthetic base','category'=>'earning','method'=>'fixed','active'=>1,
        ]);
        DB::table('salary_rates')->insert(['employee_id'=>$employee->id,'salary_component_id'=>$component,
            'user_id'=>$author->id,'effective'=>'2026-01-01','amount'=>1000,'reason'=>'Synthetic']);
        $period = $payroll->create($author,['name'=>'Concurrent synthetic payroll','starts_on'=>'2026-10-01',
            'ends_on'=>'2026-10-31','employees'=>[$employee->id]]);
        $payroll->change($author,$period,'calculate',[]);
        $payroll->change($author,$period,'review',[]);
        exit(0);
    }
    $period = DB::table('payroll_periods')->where('name','Concurrent synthetic payroll')->first();
    if ($mode === 'payroll-inspect') {
        echo json_encode(['status'=>$period->status,'finalize_events'=>DB::table('audit_logs')
            ->where('activity','payroll.finalize')->where('target_id',$period->id)->count()]),PHP_EOL;
        exit(0);
    }
    $reviewer = User::where('email',($argv[2] ?? '').'@payroll-qa.test')->firstOrFail();
    try {
        $payroll->change($reviewer,$period->id,'finalize',[]);
        exit(0);
    } catch (Illuminate\Validation\ValidationException) {
        exit(2);
    }
}
try {
    if ($mode === 'submit') {
        $date = $argv[2];
        $service->submit($employee,$employee->account,['type'=>$type->id,'from'=>$date,'until'=>$date,'reason'=>'Synthetic concurrency'],null);
    } elseif (in_array($mode,['approve','cancel'],true)) {
        $request = WorkRequest::where('employee_id',$employee->id)->latest('id')->firstOrFail();
        $service->decide($request,$owner,$mode==='approve'?'approved':'cancelled','Synthetic concurrency',null);
    } elseif ($mode === 'inspect') {
        echo json_encode(['balance'=>$service->balance($employee->id,2027),
            'ledger'=>DB::table('leave_ledger')->where('employee_id',$employee->id)->orderBy('id')->pluck('days','kind')]),PHP_EOL;
    } else {
        exit(11);
    }
} catch (Illuminate\Validation\ValidationException | Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
    exit(2);
}

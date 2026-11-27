<?php
namespace Tests\Feature;

use App\Models\{Department, Employee, Position, User, WorkLocation, WorkRequest, WorkRequestType, WorkSchedule, WorkShift};
use App\Services\{AttendanceOverview, ScheduleAssignment, WorkRequests};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkRequestTest extends TestCase {
    use RefreshDatabase;

    public function test_leave_is_reserved_approved_reported_and_refunded(): void {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-26 19:00:00','Asia/Jakarta'));
        $department = Department::create(['name'=>'Bagian Sintetis']);
        $position = Position::create(['name'=>'Jabatan Sintetis','department_id'=>$department->id]);
        $person = Employee::create(['name'=>'Karyawan Sintetis','employee_number'=>'SIM-REQ','position_id'=>$position->id]);
        $owner = User::factory()->create(['role'=>'owner']);
        $office = User::factory()->create(['role'=>'office']);
        $employee = User::factory()->create(['employee_id'=>$person->id]);
        $location = WorkLocation::create(['code'=>'SYNREQ','name'=>'Lokasi sintetis','location_type'=>'office']);
        app(ScheduleAssignment::class)->assign($owner, ['scope'=>'employee','employee_id'=>$person->id,
            'from'=>'2026-11-26','until'=>'2026-11-26','day_type'=>'work','work_shift_id'=>WorkShift::where('code','REG')->value('id'),
            'work_location_id'=>$location->id]);
        $type = WorkRequestType::create(['code'=>'TST','name'=>'Cuti sintetis','category'=>'leave','uses_balance'=>true]);
        $this->actingAs($owner)->post('/office/work-request-settings/adjust',['employee_id'=>$person->id,'year'=>2026,'days'=>2,'notes'=>'Demo'])->assertRedirect();
        $this->actingAs($employee)->post('/employee/work-requests',['type'=>$type->id,'from'=>'2026-11-26','until'=>'2026-11-26',
            'reason'=>'Data sintetis','confirmed'=>1])->assertSessionHasNoErrors();
        $record = WorkRequest::firstOrFail();
        $this->assertSame(['remaining'=>2,'reserved'=>1],app(WorkRequests::class)->balance($person->id,2026));
        $this->post('/employee/work-requests/'.$record->id.'/decide',['decision'=>'approved','notes'=>'Sendiri'])->assertForbidden();
        $this->actingAs($office)->post('/office/work-requests/'.$record->id.'/decide',['decision'=>'approved','notes'=>'Tanpa izin'])->assertForbidden();
        $this->actingAs($owner)->post('/office/work-requests/'.$record->id.'/decide',['decision'=>'approved','notes'=>'Ditinjau'])->assertSessionHasNoErrors();
        $this->assertSame('Cuti',AttendanceOverview::label(WorkSchedule::firstOrFail()));
        $this->assertSame(0,app(AttendanceOverview::class)->filter(WorkSchedule::query(),'absent')->count());
        $this->assertSame(['remaining'=>1,'reserved'=>0],app(WorkRequests::class)->balance($person->id,2026));
        $this->post('/office/work-requests/'.$record->id.'/decide',['decision'=>'approved','notes'=>'Ulang'])->assertSessionHasErrors('request');
        $this->get('/office/work-requests/'.$record->id)->assertOk()->assertSee('Ditinjau');
        $this->get('/office/work-request-settings')->assertOk();
        $this->post('/office/work-requests/'.$record->id.'/decide',['decision'=>'cancelled','notes'=>'Refund'])->assertSessionHasNoErrors();
        $this->assertSame(['remaining'=>2,'reserved'=>0],app(WorkRequests::class)->balance($person->id,2026));
        $this->actingAs($owner)->post('/office/work-request-settings/reviewer',['user_id'=>$office->id,'enabled'=>1])->assertSessionHasNoErrors();
        $employee->update(['employee_id'=>null]);
        foreach (['permission','sick','overtime'] as $category) {
            $other = WorkRequestType::create(['code'=>$category,'name'=>$category,'category'=>$category]);
            $payload = ['type'=>$other->id,'employee_id'=>$person->id,'from'=>'2026-11-26','until'=>'2026-11-26',
                'reason'=>'Data sintetis','confirmed'=>1];
            if ($category === 'overtime') $payload += ['start'=>'2026-11-26T18:00','end'=>'2026-11-26T19:00'];
            $this->actingAs($owner)->post('/office/work-requests',$payload)->assertSessionHasNoErrors();
            $created = WorkRequest::latest('id')->firstOrFail();
            $this->actingAs($office)->post('/office/work-requests/'.$created->id.'/decide',[
                'decision'=>$category==='overtime'?'approved':'rejected','notes'=>'Ditinjau','minutes'=>45,
            ])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('work_requests',['category'=>'overtime','minutes'=>60,'approved_minutes'=>45]);
        $this->actingAs(User::factory()->create())->get('/employee/work-requests/'.$record->id.'/attachment')->assertNotFound();
    }
}
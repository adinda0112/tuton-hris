<?php

namespace Tests\Feature;

use App\Models\{Employee, User};
use App\Services\AttendanceDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_is_private_and_snapshot_finalization_requires_independent_review(): void
    {
        $this->seed(\Database\Seeders\OrganizationSeeder::class);
        $employee = Employee::create(['name'=>'=SYNTHETIC','employee_number'=>'SIM-PAY','position_id'=>\App\Models\Position::firstOrFail()->id]);
        $maker = User::factory()->create(['role'=>'office','can_access_payroll'=>true]);
        $reviewer = User::factory()->create(['role'=>'office','can_access_payroll'=>true]);
        $this->mock(AttendanceDemo::class)->shouldReceive('enabled')->andReturn(true);
        $this->actingAs($maker);
        foreach ([['BASE','earning','fixed'],['DEDUCT','deduction','fixed'],['BONUS','earning','manual']] as [$code,$category,$method]) {
            $this->post('/office/payroll/components',compact('code','category','method')+['name'=>$code,'active'=>1])->assertSessionHasNoErrors();
        }
        foreach ([['BASE','2026-01-01',5000000],['BASE','2026-11-01',7000000],['DEDUCT','2026-01-01',200000]] as [$code,$effective,$amount]) {
            $this->post('/office/payroll/rates',[
                'employee_id'=>$employee->id,'salary_component_id'=>DB::table('salary_components')->where('code',$code)->value('id'),
                'effective'=>$effective,'amount'=>$amount,'reason'=>'Synthetic',
            ])->assertSessionHasNoErrors();
        }
        $data = ['name'=>'Payroll sintetis','starts_on'=>'2026-10-01','ends_on'=>'2026-10-31','employees'=>[$employee->id]];
        $this->post('/office/payroll',$data)->assertSessionHasNoErrors();
        $period = DB::table('payroll_periods')->first();
        $id = $period->id;
        $row = DB::table('payroll_entries')->first();
        $this->post('/office/payroll',$data)->assertSessionHasErrors('payroll');
        $this->post("/office/payroll/$id/adjust",[
            'entry_id'=>$row->id,'component_id'=>DB::table('salary_components')->where('code','BONUS')->value('id'),
            'amount'=>125000,'reason'=>'Synthetic bonus',
        ])->assertSessionHasNoErrors();
        foreach (['calculate','review'] as $action) $this->post("/office/payroll/$id/change",['action'=>$action,'confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_entries',['id'=>$row->id,'gross'=>5125000,'deductions'=>200000,'net'=>4925000]);
        $this->post("/office/payroll/$id/change",['action'=>'finalize','confirmed'=>1])->assertSessionHasErrors('payroll');
        $this->actingAs($reviewer)->post("/office/payroll/$id/change",['action'=>'finalize','confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_periods',['id'=>$id,'status'=>'final','reviewed_by'=>$reviewer->id,'paid_at'=>null]);
        $this->post("/office/payroll/$id/change",['action'=>'calculate','confirmed'=>1])->assertSessionHasErrors('payroll');
        $detail = $this->get("/office/payroll/$id/entry/{$row->id}")->assertOk()->assertSee('4.925.000');
        $this->assertStringContainsString('no-store',$detail->headers->get('Cache-Control'));
        $pdf = $this->post("/office/payroll/$id/export/pdf/{$row->id}")->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $csv = $this->post("/office/payroll/$id/export/csv")->assertOk();
        $this->assertStringContainsString("'=SYNTHETIC",$csv->streamedContent());
        foreach (['owner','employee','office'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role,'can_access_payroll'=>false]))
                ->post("/office/payroll/$id/export/pdf/{$row->id}")->assertForbidden();
        }
        $this->assertDatabaseHas('audit_logs',['activity'=>'payroll.export_pdf','target_id'=>$id]);
    }
}
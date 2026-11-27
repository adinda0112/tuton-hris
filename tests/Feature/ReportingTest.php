<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_are_private_and_exports_require_post_and_office_access(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'employee']))
            ->get('/office/reports')->assertForbidden();
        $this->post('/office/reports/export',['format'=>'xlsx'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'office']))
            ->get('/office/reports')->assertOk()->assertSee('Tidak tersedia')->assertDontSee('Penggajian');
        $this->get('/office/reports?format=csv')->assertStatus(405);
        $this->get('/office/reports?from=2026-01-01&until=2026-12-31')->assertUnprocessable();
        $this->post('/office/reports/export',['format'=>'csv'])->assertOk()->assertDownload('laporan-kehadiran.csv');
        $this->post('/office/reports/export',['format'=>'pdf'])->assertOk()->assertHeader('Content-Type','application/pdf');
        $response = $this->post('/office/reports/export',['format'=>'xlsx'])->assertOk();
        $this->assertStringStartsWith('PK', $response->getContent());
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('audit_logs',['activity'=>'reports.attendance_export_xlsx']);
    }

    public function test_spreadsheet_keeps_untrusted_text_in_a_literal_cell(): void
    {
        $data = app(ReportSpreadsheet::class)->render([['=1+1',7]]);
        $this->assertStringContainsString('<c t="inlineStr"><is><t xml:space="preserve">=1+1</t>', $data);
        $this->assertStringContainsString('<c><v>7</v></c>', $data);
    }
}
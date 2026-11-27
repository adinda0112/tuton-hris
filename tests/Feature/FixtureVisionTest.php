<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AttendanceDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class FixtureVisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixture_routes_are_isolated_and_never_record_attendance(): void
    {
        Process::fake();
        $employee = User::factory()->create(['role' => 'employee']);
        $this->actingAs($employee)->get('/employee/vision-fixture')->assertNotFound();
        $this->mock(AttendanceDemo::class)->shouldReceive('enabled')->andReturn(true);
        $this->get('/office/vision-fixture')->assertForbidden();
        $this->get('/employee/vision-fixture')->assertOk()->assertSee('SIMULASI');
        $this->post('/employee/vision-fixture', ['action' => 'enroll'])->assertSessionHasErrors('action');
        $this->post('/employee/vision-fixture', ['action' => 'check_in', 'verified' => true])->assertSessionHasErrors('verified');
        $this->post('/employee/vision-fixture', ['action' => 'check_in'])->assertSessionHas('status', 'Runner computer vision belum tersedia pada server demo.');
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('biometric_templates', 0);
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->post('/office/vision-fixture', ['action' => 'enroll'])
            ->assertSessionHas('status', 'Runner computer vision belum tersedia pada server demo.');
        Process::assertNothingRan();
    }
}

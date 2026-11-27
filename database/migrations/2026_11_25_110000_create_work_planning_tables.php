<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 120);
            $table->text('address')->nullable();
            $table->string('location_type', 20);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('radius_meters')->nullable();
            $table->boolean('geofence_enabled')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 120);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('break_minutes');
            $table->unsignedSmallInteger('late_tolerance_minutes');
            $table->boolean('is_overnight');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 120);
            $table->string('application_name', 120);
            $table->string('timezone', 64);
            $table->json('working_days');
            $table->foreignId('default_shift_id')->constrained('work_shifts')->restrictOnDelete();
            $table->json('attendance_methods');
            $table->boolean('location_validation')->default(false);
            $table->timestamps();
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_shift_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('work_location_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->date('work_date')->index();
            $table->boolean('is_working');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->json('shift_snapshot')->nullable();
            $table->string('location_name', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });

        Schema::create('work_schedule_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained()->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->json('previous_assignment');
            $table->timestamp('created_at');
        });

        $shift = DB::table('work_shifts')->insertGetId([
            'code' => 'REG', 'name' => 'Reguler', 'start_time' => '08:00:00', 'end_time' => '17:00:00',
            'break_minutes' => 60, 'late_tolerance_minutes' => 15, 'is_overnight' => false, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('attendance_settings')->insert([
            'id' => 1, 'company_name' => 'CV TUTON', 'application_name' => 'TUTON HRIS', 'timezone' => 'Asia/Jakarta',
            'working_days' => json_encode([1, 2, 3, 4, 5, 6]), 'default_shift_id' => $shift,
            'attendance_methods' => json_encode(['mobile', 'kiosk']), 'location_validation' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        foreach (['work_schedule_revisions', 'work_schedules', 'attendance_settings', 'work_shifts', 'work_locations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

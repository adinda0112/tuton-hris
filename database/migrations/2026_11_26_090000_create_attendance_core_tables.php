<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_schedule_id')->unique()->constrained()->restrictOnDelete();
            $table->date('work_date')->index();
            $table->dateTime('scheduled_start_at');
            $table->dateTime('scheduled_end_at');
            $table->unsignedSmallInteger('late_tolerance_minutes');
            $table->unsignedSmallInteger('break_minutes');
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();
            $table->string('check_in_source', 32);
            $table->string('check_out_source', 32)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });

        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->dateTime('event_at');
            $table->string('source', 32);
            $table->string('verification_method', 32)->nullable();
            $table->json('changes')->nullable();
            $table->index(['attendance_id', 'event_at']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained()->restrictOnDelete();
            $table->foreignId('pending_schedule_id')->nullable()->unique()->constrained('work_schedules')->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->string('correction_type', 20);
            $table->dateTime('requested_check_in_at')->nullable();
            $table->dateTime('requested_check_out_at')->nullable();
            $table->string('reason', 500);
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_notes', 500)->nullable();
            $table->string('baseline', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('attendances');
    }
};

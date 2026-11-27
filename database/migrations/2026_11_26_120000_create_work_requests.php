<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('work_request_types', function (Blueprint $t) {
            $t->id(); $t->string('code', 24)->unique(); $t->string('name', 100);
            $t->enum('category', ['permission','sick','leave','overtime']);
            $t->boolean('active')->default(true); $t->boolean('uses_balance')->default(false);
            $t->boolean('attachment_required')->default(false); $t->boolean('retroactive')->default(false);
            $t->text('terms')->nullable(); $t->timestamps();
        });
        Schema::create('work_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained(); $t->foreignId('work_request_type_id')->constrained();
            $t->foreignId('requested_by')->constrained('users');
            $t->string('category', 16); $t->boolean('uses_balance'); $t->string('status', 16)->default('pending');
            $t->date('from'); $t->date('until'); $t->unsignedSmallInteger('days');
            $t->timestamp('starts_at')->nullable(); $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('minutes')->nullable(); $t->unsignedInteger('approved_minutes')->nullable();
            $t->text('reason'); $t->string('attachment')->nullable(); $t->timestamps();
            $t->index(['employee_id','status','from','until']);
        });
        Schema::create('work_request_schedules', function (Blueprint $t) {
            $t->foreignId('work_request_id')->constrained(); $t->foreignId('work_schedule_id')->constrained();
            $t->string('snapshot',64); $t->primary(['work_request_id','work_schedule_id']); $t->index('work_schedule_id');
        });
        Schema::create('work_request_reviews', function (Blueprint $t) {
            $t->id(); $t->foreignId('work_request_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->string('previous',16); $t->string('status',16); $t->text('notes'); $t->timestamps();
        });
        Schema::create('leave_ledger', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->foreignId('work_request_id')->nullable()->constrained(); $t->unsignedSmallInteger('year');
            $t->integer('days'); $t->string('kind',20); $t->string('notes',250)->nullable(); $t->timestamps();
            $t->unique(['work_request_id','kind']); $t->index(['employee_id','year']);
        });
        Schema::create('work_request_reviewers', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained();
        });
    }
    public function down(): void {
        foreach (['work_request_reviewers','leave_ledger','work_request_reviews','work_request_schedules','work_requests','work_request_types'] as $table) Schema::dropIfExists($table);
    }
};
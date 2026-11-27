<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $t) {
            $t->id(); $t->string('code',24)->unique(); $t->string('name',100);
            $t->enum('category',['earning','deduction']); $t->enum('method',['fixed','manual']);
            $t->boolean('active')->default(false); $t->timestamps();
        });
        Schema::create('salary_rates', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->constrained();
            $t->foreignId('salary_component_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->date('effective'); $t->unsignedBigInteger('amount'); $t->string('reason',250); $t->timestamps();
            $t->unique(['employee_id','salary_component_id','effective']);
        });
        Schema::create('payroll_periods', function (Blueprint $t) {
            $t->id(); $t->string('name',100); $t->date('starts_on'); $t->date('ends_on'); $t->date('payment_on')->nullable();
            $t->string('status',16)->default('draft'); $t->foreignId('created_by')->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users'); $t->timestamp('finalized_at')->nullable();
            $t->timestamp('paid_at')->nullable(); $t->string('payment_reference',120)->nullable();
            $t->boolean('simulation'); $t->timestamps(); $t->index(['starts_on','ends_on']);
        });
        Schema::create('payroll_entries', function (Blueprint $t) {
            $t->id(); $t->foreignId('payroll_period_id')->constrained(); $t->foreignId('employee_id')->constrained();
            $t->unsignedBigInteger('gross')->default(0); $t->unsignedBigInteger('deductions')->default(0);
            $t->unsignedBigInteger('net')->default(0); $t->json('snapshot')->nullable(); $t->timestamps();
            $t->unique(['payroll_period_id','employee_id']); $t->index('employee_id');
        });
        Schema::create('payroll_adjustments', function (Blueprint $t) {
            $t->id(); $t->foreignId('payroll_entry_id')->constrained();
            $t->foreignId('salary_component_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->unsignedBigInteger('amount'); $t->string('reason',250); $t->timestamps();
            $t->unique(['payroll_entry_id','salary_component_id']);
        });
        Schema::create('payroll_contributors', function (Blueprint $t) {
            $t->foreignId('payroll_period_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->primary(['payroll_period_id','user_id']);
        });
    }

    public function down(): void
    {
        foreach (['payroll_contributors','payroll_adjustments','payroll_entries','payroll_periods','salary_rates','salary_components'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
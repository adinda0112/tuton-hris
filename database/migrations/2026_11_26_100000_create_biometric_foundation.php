<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('biometric_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'active', 'revoked'])->default('pending');
            $table->string('model_version', 120)->nullable();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('biometric_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained('biometric_enrollments')->restrictOnDelete();
            $table->longText('payload');
            $table->string('key_version', 40);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::create('verification_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('enrollment_id')->constrained('biometric_enrollments')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('action', ['check_in', 'check_out']);
            $table->string('context_hash', 64);
            $table->enum('status', ['pending', 'rejected', 'consumed'])->default('pending');
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('verification_transactions');
        Schema::dropIfExists('biometric_templates');
        Schema::dropIfExists('biometric_enrollments');
    }
};

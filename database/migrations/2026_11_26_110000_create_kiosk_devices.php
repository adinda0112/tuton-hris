<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('kiosk_devices', function (Blueprint $table) {
            $table->id(); $table->string('name', 100); $table->string('code', 40)->unique();
            $table->foreignId('work_location_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('credential_hash')->nullable();
            $table->unsignedInteger('credential_version')->default(1);
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('last_seen_at')->nullable(); $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('kiosk_devices'); }
};

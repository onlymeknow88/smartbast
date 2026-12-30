<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('username')->nullable();
            $table->enum('user_type', ['internal', 'vendor'])->nullable();
            $table->enum('login_method', ['PASSWORD', 'AZURE_SSO', 'PASSWORD+OTP', 'AZURE_SSO+OTP']);
            $table->enum('status', ['SUCCESS', 'FAILED', 'OTP_SENT', 'OTP_FAILED', 'OTP_VERIFIED']);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->timestamp('otp_requested_at')->nullable();
            $table->timestamp('otp_verified_at')->nullable();
            $table->timestamp('logged_in_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_logs');
    }
};

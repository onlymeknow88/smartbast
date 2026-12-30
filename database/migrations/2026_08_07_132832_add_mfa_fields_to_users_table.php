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
        Schema::table('users', function (Blueprint $table) {
            $table->tinyInteger('mfa_enabled')->default(0)->after('isActiveAccess');
            $table->unsignedInteger('failed_login_count')->default(0)->after('mfa_enabled');
            $table->timestamp('last_failed_login_at')->nullable()->after('failed_login_count');
            $table->string('otp_token', 64)->nullable()->after('otp_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['mfa_enabled', 'failed_login_count', 'last_failed_login_at', 'otp_token']);
        });
    }
};

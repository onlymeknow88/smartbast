<?php

namespace App\Services;

use App\Models\LoginLog;

class LoginLogService
{
    /**
     * Log a login event.
     */
    public static function log(
        ?int $userId,
        ?string $username,
        ?string $userType,
        string $method,
        string $status,
        ?string $ipAddress,
        ?string $userAgent,
        ?string $failureReason = null,
        $otpRequestedAt = null,
        $otpVerifiedAt = null,
        $loggedInAt = null
    ): LoginLog {
        return LoginLog::create([
            'user_id' => $userId,
            'username' => $username,
            'user_type' => $userType,
            'login_method' => $method,
            'status' => $status,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'failure_reason' => $failureReason,
            'otp_requested_at' => $otpRequestedAt,
            'otp_verified_at' => $otpVerifiedAt,
            'logged_in_at' => $loggedInAt,
        ]);
    }
}

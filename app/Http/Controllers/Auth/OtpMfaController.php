<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\OtpMfaService;
use App\Services\LoginLogService;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class OtpMfaController extends Controller
{
    /**
     * Verify OTP code and finish login process.
     */
    public function verify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp_token' => 'required|string',
            'otp_code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        $user = User::where('otp_token', $request->otp_token)->with('roles')->first();

        if (!$user) {
            return ResponseFormatter::error('Sesi OTP tidak valid.', 401);
        }

        $loginType    = $user->getLoginType();
        $loginMethod  = $loginType === 'vendor' ? 'PASSWORD+OTP' : 'AZURE_SSO+OTP';

        // Check if OTP is expired
        if ($user->otp_expires_at && (\Carbon\Carbon::parse($user->otp_expires_at))->isPast()) {
            LoginLogService::log(
                $user->id, $user->username, $loginType, $loginMethod,
                'OTP_FAILED', $request->ip(), $request->header('User-Agent'), 'OTP code expired'
            );
            return ResponseFormatter::error('Kode OTP telah kadaluarsa.', 401);
        }

        if (OtpMfaService::verifyOtp($user, $request->otp_code)) {
            $user->update([
                'otp'               => null,
                'otp_expires_at'    => null,
                'otp_token'         => null,
                'is_active'         => true,
                'is_login'          => true,
                'last_login_at'     => now(),
                'failed_login_count'=> 0,
            ]);

            // Refresh model setelah update untuk memastikan tidak return collection
            $user = User::where('id', $user->id)->with('roles')->first();

            auth('api')->login($user);
            $token          = JWTAuth::fromUser($user);
            $tokenTTL       = Auth::factory()->getTTL();
            $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

            LoginLogService::log(
                $user->id, $user->username, $loginType, $loginMethod,
                'SUCCESS', $request->ip(), $request->header('User-Agent'),
                null, null, now(), now()
            );

            return ResponseFormatter::success([
                'access_token' => $token,
                'token_type'   => 'Bearer',
                'expires_in'   => $tokenTTL * 60,
                'expires_at'   => $tokenExpiresAt,
                'type'         => $loginType,
                'user'         => $user->name,
                'uname'        => $user->username,
                'is_active'    => true,
            ], 'OTP Verified, login success.');
        }

        // Invalid OTP attempt
        LoginLogService::log(
            $user->id, $user->username, $loginType, $loginMethod,
            'OTP_FAILED', $request->ip(), $request->header('User-Agent'), 'Invalid OTP code entered'
        );

        return ResponseFormatter::error('Kode OTP yang Anda masukkan salah.', 401);
    }

    /**
     * Resend OTP code using the existing otp_token.
     */
    public function resend(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        $user = User::where('otp_token', $request->otp_token)->with('roles')->first();

        if (!$user) {
            return ResponseFormatter::error('Sesi OTP tidak valid.', 401);
        }

        $otpToken    = OtpMfaService::generateAndSendOtp($user);
        $loginType   = $user->getLoginType();
        $loginMethod = $loginType === 'vendor' ? 'PASSWORD+OTP' : 'AZURE_SSO+OTP';

        LoginLogService::log(
            $user->id, $user->username, $loginType, $loginMethod,
            'OTP_SENT', $request->ip(), $request->header('User-Agent'), 'OTP resend requested'
        );

        return ResponseFormatter::success([
            'otp_token'      => $otpToken,
            'masked_email'   => preg_replace('/(?<=.).(?=.*@)/', '*', $user->email),
            'expires_in_seconds' => 600,
        ], 'OTP has been resent to your email.');
    }
}

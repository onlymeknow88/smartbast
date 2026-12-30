<?php

namespace App\Services;

use App\Models\User;
use App\Models\AppSetting;
use App\Models\EInvoice\Vendor;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

class OtpMfaService
{
    /**
     * Ambil email tujuan OTP: untuk vendor gunakan EmailPIC/Email dari tabel vendors (fresh),
     * untuk demo gunakan user->email. Ini perbaiki kasus user->email stale vs vendor EmailPIC.
     */
    public static function resolveRecipientEmail(User $user): string
    {
        $default = $user->email;

        // Hanya coba resolve vendor jika user punya role vendor atau username numeric (VendorNo)
        $isVendor = $user->hasRole('vendor') || preg_match('/^\d+$/', (string) $user->username);

        if ($isVendor) {
            // Cari vendor via beberapa kunci umum
            $vendor = Vendor::where('UserName', $user->username)
                ->orWhere('VendorNo', $user->username)
                ->orWhere('Email', $user->email)
                ->orWhere('EmailPIC', $user->email)
                ->first();

            // Fallback: username adalah email (vendor manual seperti demo.user13@example.com)
            if (! $vendor && filter_var($user->username, FILTER_VALIDATE_EMAIL)) {
                $vendor = Vendor::where('Email', $user->username)
                    ->orWhere('EmailPIC', $user->username)
                    ->orWhere('Email', $user->email)
                    ->orWhere('EmailPIC', $user->email)
                    ->first();
            }

            if ($vendor) {
                $vendorEmail = trim((string) ($vendor->EmailPIC ?: $vendor->Email));
                if (! empty($vendorEmail) && filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
                    if ($vendorEmail !== $default) {
                        Log::channel('auth')->info('OTP recipient resolved to vendor EmailPIC/Email', [
                            'user' => $user->username,
                            'user_email' => $default,
                            'vendor_email' => $vendorEmail,
                            'vendor_no' => $vendor->VendorNo,
                        ]);
                    }
                    return $vendorEmail;
                }
            }
        }

        return $default;
    }

    /**
     * Generate OTP, hash it, store UUID token and send the email.
     */
    public static function generateAndSendOtp(User $user): ?string
    {
        // 6 digit numeric code
        $otpCode = (string) rand(100000, 999999);
        $otpExpiresAt = now()->addMinutes(10);
        $otpToken = Str::uuid()->toString();

        // Hash the OTP code for database storage
        $hashedOtp = Hash::make($otpCode);

        $user->update([
            'otp' => $hashedOtp,
            'otp_expires_at' => $otpExpiresAt,
            'otp_token' => $otpToken,
        ]);

        // Kirim email via Power Automate
        $url = AppSetting::getValue('power_automate_email');

        $msgBody = View::make('email.otp.verification_otp', [
            'otp' => $otpCode, // Send plain OTP to the user's email
        ])->render();

        // Resolve penerima: vendor → EmailPIC/Email fresh, demo → user->email
        $recipientEmail = self::resolveRecipientEmail($user);

        $data = [
            'Title' => 'DocApp BAPP / BAST: Your OTP for Email Verification',
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            'SendTo' => $recipientEmail,
            'SendCC' => '',
            'Key' => setting('power_automate_notification_key'), // Ganti dengan env('EMAIL_API_KEY') jika memungkinkan
        ];

        // Catat ke log untuk kemudahan debugging (local maupun production)
        Log::channel('auth')->info('OTP generated', [
            'user' => $user->username,
            'email' => $user->email,
            'recipient' => $recipientEmail,
            'is_vendor' => $recipientEmail !== $user->email,
            'otp_token' => $otpToken,
            'environment' => app()->environment(),
            'power_automate_configured' => !empty($url),
        ]);

        if (! app()->environment('production')) {
            Log::info("=== NON-PRODUCTION OTP (EMAIL SKIPPED) ===");
            Log::info("Env: " . app()->environment());
            Log::info("User: " . $user->username);
            Log::info("OTP Code: " . $otpCode);
            Log::info("OTP Token: " . $otpToken);
            Log::info("==========================================");

            return $otpToken;
        }

        // Kirim email via Power Automate (production only)
        if (!empty($url)) {
            try {
                $response = Http::post($url, $data);
                if ($response->failed()) {
                    Log::channel('auth')->error('Power Automate OTP Email HTTP Failure: Status ' . $response->status() . ' - Body: ' . $response->body(), [
                        'send_to' => $recipientEmail,
                    ]);
                } else {
                    Log::channel('auth')->info('OTP email sent via Power Automate', [
                        'send_to' => $recipientEmail,
                    ]);
                }
            } catch (\Exception $e) {
                Log::channel('auth')->error('Failed to send OTP email via Power Automate: ' . $e->getMessage(), [
                    'send_to' => $recipientEmail,
                ]);
            }
        } else {
            Log::channel('auth')->error('OTP email NOT sent: power_automate_email (AppSetting) is empty.', [
                'send_to' => $recipientEmail,
                'user' => $user->username,
            ]);
        }

        return $otpToken;
    }

    /**
     * Verify input OTP code against hashed OTP code stored in db.
     */
    public static function verifyOtp(User $user, string $otpInput): bool
    {
        if (!$user->otp || !$user->otp_expires_at) {
            return false;
        }

        $otpExpiresAt = $user->otp_expires_at instanceof \Carbon\Carbon 
            ? $user->otp_expires_at 
            : \Carbon\Carbon::parse($user->otp_expires_at);

        if ($otpExpiresAt->isPast()) {
            return false;
        }

        if (Hash::check($otpInput, $user->otp)) {
            return true;
        }

        return false;
    }
}

<?php

namespace App\Http\Controllers\Auth;

use Carbon\Carbon;
use App\Models\Role;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Office365;
use App\Models\AppSetting;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\EInvoice\Vendor;
use App\Models\MasterLookupValue;
use App\Helpers\ResponseFormatter;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'dept_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        $token = Str::uuid();

        $user = User::create([
            'username' => $request->email,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make(env('DEMO_DEFAULT_PASSWORD', 'demo-password-change-me')), // Default password
            'DeptId' => $request->dept_id,
            'approval_token' => $token,
        ]);

        $user['department'] = MasterLookupValue::where('Group', 'DeptGroup')->where('Value', $request->dept_id)->first()->Text ?? null;

        $payloadApproval = $token;
        $encryptedApproval = Crypt::encryptString($payloadApproval);

        $approvalApprovalUrl = rtrim(config('app.url'), '/') . '/activasi-email-demo?token='.$encryptedApproval;
        // $approvalRejectedUrl = 'https://smartbast.example.com/activasi-email-demo?token='.$encryptedReject;

        $url = setting('power_automate_email');

        $msgBody = View::make('email.verifikasi_email_demo', [
            'user' => $user,
            'approvalApprovalUrl' => $approvalApprovalUrl,
            // 'approvalRejectedUrl' => $approvalRejectedUrl,
        ])->render();

        $emailTo = AppSetting::getValue('email_verifikasi_tim_application');

        // dd($emailTo);

        $data = [
            'Title' => 'Verifikasi Email Demo',
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            'SendTo' => $emailTo,
            // 'SendTo' => 'demo.user9@example.com',
            'SendCC' => '',
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        if (! app()->environment('production')) {
            Log::info('Skip registration verification email (non-production)', [
                'env' => app()->environment(),
                'send_to' => $emailTo,
            ]);
        } elseif (!empty($url)) {
            Http::post($url, $data);
        } else {
            Log::error('Power Automate Email URL is empty.');
        }

        return ResponseFormatter::success([
            'user' => $user,
        ], 'User registered successfully');
    }

    public function redirectToAzure()
    {
        // Menggunakan ID 2 sesuai dengan konfigurasi autentikasi yang benar
        $Office365 = Office365::for(Office365::PURPOSE_LOGIN);

        $client_id = $Office365->client_id;
        $tenant_id = $Office365->tenant_id;
        $scope = 'openid profile email User.Read';

        // Menggunakan redirect URI berdasarkan environment
        $redirect_uri = app()->environment('local')
            ? 'http://localhost/docapproval/public/auth/azure/callback'
            : rtrim(config('app.url'), '/') . '/auth/azure/callback';

        $authUri = 'https://login.microsoftonline.com/' . $tenant_id
            . '/oauth2/v2.0/authorize?client_id=' . $client_id
            . '&scope=' . $scope
            . '&redirect_uri=' . urlencode($redirect_uri)
            . '&response_type=code'
            . '&approval_prompt=auto';

        return redirect($authUri);
    }

    public function handleAzureCallback(Request $request)
    {
        $code = $request->input('code');

        if (! $code) {
            return response()->json(['error' => 'Authorization code is missing.'], 400);
        }

        // Menggunakan ID 2 sesuai dengan konfigurasi autentikasi yang benar
        $Office365 = Office365::for(Office365::PURPOSE_LOGIN);

        // Menggunakan redirect URI berdasarkan environment
        $redirect_uri = app()->environment('local')
            ? 'http://localhost/docapproval/public/auth/azure/callback'
            : rtrim(config('app.url'), '/') . '/auth/azure/callback';

        $baseUrl = app()->environment('local')
            ? 'http://docapproval.test'
            : rtrim(config('app.url'), '/');

        // Exchange the authorization code for an access token
        $response = Http::asForm()->post('https://login.microsoftonline.com/'.$Office365->tenant_id.'/oauth2/v2.0/token', [
            'client_id' => $Office365->client_id,
            'client_secret' => $Office365->client_secret,
            'code' => $code,
            'redirect_uri' => $redirect_uri,
            'grant_type' => 'authorization_code',
        ]);

        if ($response->failed()) {
            return response()->json(['error' => 'Failed to retrieve access token.'], 500);
        }

        $tokenData = $response->json();

        // dd($tokenData);

        $accessToken = $tokenData['access_token'];

        // Fetch user information from Microsoft Graph API
        $userResponse = Http::withHeaders([
            'Authorization' => 'Bearer '.$accessToken,
        ])->get('https://graph.microsoft.com/v1.0/me');

        if ($userResponse->failed()) {
            return response()->json(['error' => 'Failed to retrieve user information.'], 500);
        }

        $userData = $userResponse->json();

        // dd($userData);

        // Extract user details
        $email = $userData['mail'] ?? $userData['userPrincipalName'];
        $name = $userData['displayName'];

        // ✅ VALIDASI: Hanya allow email @demo.com (Case-Insensitive)
        if (! str_ends_with(strtolower($email), '@demo.com')) {
            return redirect($baseUrl.'/login?error=unauthorized_domain&message='.urlencode('Only @demo.com email addresses are allowed to login via Microsoft.'));
        }

        // Check if the user exists in your database
        $existingUser = User::firstOrCreate(
            ['email' => $email],
            [
                'username' => $email,
                'name' => $name,
                'password' => bcrypt(\Illuminate\Support\Str::random(16)),
            ]
        );

        // Assign role if not already assigned
        $demoRole = Role::where('slug', 'demo')->first();
        if ($demoRole && !$existingUser->roles()->where('role_id', $demoRole->id)->exists()) {
            $existingUser->roles()->sync([$demoRole->id]);
        }

        // Check MFA for Azure SSO login (Azure SSO login triggers MFA)
        if ($existingUser->mfa_enabled) {
            $otpToken = \App\Services\OtpMfaService::generateAndSendOtp($existingUser);

            \App\Services\LoginLogService::log(
                $existingUser->id,
                $existingUser->username,
                'internal',
                'AZURE_SSO+OTP',
                'OTP_SENT',
                $request->ip(),
                $request->header('User-Agent'),
                'Azure SSO login successful, sending MFA OTP'
            );

            // Redirect directly to the OTP verification view passing the temporary session token
            return redirect($baseUrl.'/auth/otp-verification?otp_token=' . $otpToken . '&uname=' . urlencode($existingUser->username));
        }

        // Generate token for the user (No MFA)
        auth('api')->login($existingUser);
        $token = JWTAuth::fromUser($existingUser);

        // Update last login time
        $existingUser->update([
            'is_login' => true,
            'is_active' => true,
            'last_login_at' => now(),
            'failed_login_count' => 0,
        ]);

        \App\Services\LoginLogService::log(
            $existingUser->id,
            $existingUser->username,
            'internal',
            'AZURE_SSO',
            'SUCCESS',
            $request->ip(),
            $request->header('User-Agent'),
            null,
            null,
            null,
            now()
        );

        $deptUser = $existingUser->DeptId ?? null;
        $tokenTTL = Auth::factory()->getTTL();
        $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

        // Determine user type based on actual role
        $existingUser->load('roles');
        $type = $existingUser->getLoginType();

        // Return the token and user details to the frontend
        return redirect($baseUrl.'/auth/azure/callback-success?token='.$token.'&type='.$type.'&uname='.$existingUser->username.'&user='.$existingUser->name.'&deptUser='.$deptUser.'&token_expired='.$tokenTTL.'&expires_at='.urlencode($tokenExpiresAt));
    }

    // public function handleAzureCallback(Request $request)
    // {
    //     $code = $request->input('code');

    //     if (!$code) {
    //         return response()->json(['error' => 'Authorization code is missing.'], 400);
    //     }

    //     $Office365 = Office365::for(Office365::PURPOSE_LOGIN);

    //     // Exchange the authorization code for an access token
    //     $response = Http::asForm()->post('https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/token', [
    //         'client_id' => $Office365->client_id,
    //         'client_secret' => $Office365->client_secret,
    //         'code' => $code,
    //         'redirect_uri' => 'https://smartbast.example.com/auth/azure/callback',
    //         'grant_type' => 'authorization_code',
    //     ]);



    //     if ($response->failed()) {
    //         return response()->json(['error' => 'Failed to retrieve access token.'], 500);
    //     }

    //     $tokenData = $response->json();

    //     // dd($tokenData);


    //     $accessToken = $tokenData['access_token'];

    //     // Fetch user information from Microsoft Graph API
    //     $userResponse = Http::withHeaders([
    //         'Authorization' => 'Bearer ' . $accessToken,
    //     ])->get('https://graph.microsoft.com/v1.0/me');

    //     if ($userResponse->failed()) {
    //         return response()->json(['error' => 'Failed to retrieve user information.'], 500);
    //     }

    //     $userData = $userResponse->json();

    //     // dd($userData);

    //     // Extract user details
    //     $email = $userData['mail'] ?? $userData['userPrincipalName'];
    //     $name = $userData['displayName'];

    //       // ✅ VALIDASI: Hanya allow email @demo.com
    //     if (!str_ends_with($email, '@demo.com')) {
    //         return redirect('https://smartbast.example.com/login?error=unauthorized_domain&message=' . urlencode('Only @demo.com email addresses are allowed to login via Microsoft.'));
    //     }

    //     // Check if the user exists in your database
    //     $existingUser = User::firstOrCreate(
    //         ['email' => $email],
    //         [
    //             'username' => $email,
    //             'name' => $name,
    //             'password' => bcrypt(\Illuminate\Support\Str::random(16)),
    //         ]
    //     );

    //      // Assign role if not already assigned
    //     $demoRole = Role::where('slug', 'demo')->first();
    //     if ($demoRole && !$existingUser->roles()->where('role_id', $demoRole->id)->exists()) {
    //         $existingUser->roles()->sync([$demoRole->id]);
    //     }

    //      // Check MFA for Azure SSO login (Azure SSO login triggers MFA)
    //     if ($existingUser->mfa_enabled) {
    //         $otpToken = \App\Services\OtpMfaService::generateAndSendOtp($existingUser);

    //         \App\Services\LoginLogService::log(
    //             $existingUser->id,
    //             $existingUser->username,
    //             'internal',
    //             'AZURE_SSO+OTP',
    //             'OTP_SENT',
    //             $request->ip(),
    //             $request->header('User-Agent'),
    //             'Azure SSO login successful, sending MFA OTP'
    //         );

    //         // Redirect directly to the OTP verification view passing the temporary session token
    //         return redirect('http://smartbast.example.com/auth/otp-verification?otp_token=' . $otpToken . '&uname=' . urlencode($existingUser->username));
    //     }

    //    // Generate token for the user (No MFA)
    //     auth('api')->login($existingUser);
    //     $token = JWTAuth::fromUser($existingUser);

    //     // Update last login time
    //     $existingUser->update([
    //         'is_login' => true,
    //         'last_login_at' => now(),
    //         'failed_login_count' => 0,
    //     ]);

    //      \App\Services\LoginLogService::log(
    //         $existingUser->id,
    //         $existingUser->username,
    //         'internal',
    //         'AZURE_SSO',
    //         'SUCCESS',
    //         $request->ip(),
    //         $request->header('User-Agent'),
    //         null,
    //         null,
    //         null,
    //         now()
    //     );

    //     $deptUser = $existingUser->DeptId ?? null;
    //     $tokenTTL = Auth::factory()->getTTL();
    //     $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

    //     // Determine user type based on actual role
    //     $existingUser->load('roles');
    //     $type = $existingUser->getLoginType();

    //     // Return the token and user details to the frontend
    //      return redirect('https://smartbast.example.com/auth/azure/callback-success?token='.$token.'&type='.$type.'&uname='.$existingUser->username.'&user='.$existingUser->name.'&deptUser='.$deptUser.'&token_expired='.$tokenTTL.'&expires_at='.urlencode($tokenExpiresAt));
    // }

    public function handleAzureCallbackSuccess(Request $request)
    {
                $user = User::where('username', $request->uname)->first();
        // ✅ Validasi: cek apakah user punya role aktif
        if (!$user || !$user->roles()->exists()) {

            return inertia('404', [
                'message' => 'You do not have authorization. Please contact the administrator.',
            ]);
        }
        // dd($request->all());
       return inertia('Auth/AzureCallbackSuccess', [
           'token' => $request->token,
            'type' => $request->type,
            'user' => $request->user,
            'uname' => $request->uname,
            'deptUser' => $request->deptUser,
            'token_expired' => $request->token_expired,
            'expires_at' => $request->expires_at,
        ]);
    }

    public function redirectToAzureLogout()
    {

        $Office365 = Office365::for(Office365::PURPOSE_LOGIN);
        $logoutUrl = 'https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/logout?' . http_build_query([
            'post_logout_redirect_uri' => rtrim(config('app.url'), '/') . '/login', // Redirect after logout
        ]);

        return redirect($logoutUrl);
    }


      public function store(Request $request)
    {
        // Validasi input
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        // Coba login sebagai Vendor terlebih dahulu
        $vendor = Vendor::where('UserName', $request->username)->first();

        if ($vendor) {
            // Menentukan email tujuan (EmailPIC dengan fallback ke Email utama)
            $vendorEmail = $vendor->EmailPIC ?: $vendor->Email;

            // Sinkronisasi ke tabel users jika belum ada
            $isUserExist = User::where('username', $vendor->UserName)->first();

            if (! $isUserExist) {
                $isUserExist = User::create([
                    'username' => $vendor->UserName,
                    'email' => $vendorEmail,
                    'password' => Hash::isHashed($vendor->Password) ? $vendor->Password : Hash::make($vendor->Password),
                    'name' => $vendor->VendorName,
                    'is_active' => false, // Default tidak aktif sampai verifikasi OTP
                ]);
            }

            // Verifikasi password (dukung hash bcrypt dari vendor baru dan plain text legacy)
            $vendorPassword = (string) $vendor->Password;
            $passwordValid = Hash::isHashed($vendorPassword)
                ? Hash::check($request->password, $vendorPassword)
                : $vendorPassword !== '' && hash_equals($vendorPassword, $request->password);

            if (! $passwordValid) {
                return response()->json(['error' => 'Invalid credentials'], 401);
            }

            // Pastikan $isUserExist tidak null sebelum akses properti
            if (! $isUserExist) {
                return response()->json(['error' => 'User synchronization failed'], 500);
            }

            // Cek atau assign role "vendor" via role_user pivot
            $vendorRole = Role::where('slug', 'vendor')->first();
            if ($vendorRole && !$isUserExist->roles()->where('role_id', $vendorRole->id)->exists()) {
                $isUserExist->roles()->sync([$vendorRole->id]);
            }

            // Jika user belum aktif atau MFA diaktifkan untuk vendor, kirim OTP (dilewati di APP_ENV=local)
            if (! app()->environment('local') && (!$isUserExist->is_active || $isUserExist->mfa_enabled)) {
                // Generate and send OTP using our service (handles hashed OTP and otp_token)
                $otpToken = \App\Services\OtpMfaService::generateAndSendOtp($isUserExist);

                $tokenTTL = Auth::factory()->getTTL();

                \App\Services\LoginLogService::log(
                    $isUserExist->id,
                    $vendor->UserName,
                    'vendor',
                    'PASSWORD+OTP',
                    'OTP_SENT',
                    $request->ip(),
                    $request->header('User-Agent'),
                    'MFA OTP sent to vendor email'
                );

                return ResponseFormatter::success([
                    'otp_required' => true,
                    'otp_token' => $otpToken,
                    'type' => 'vendor',
                    'is_active' => (bool)$isUserExist->is_active,
                    'vendor_email' => preg_replace('/(?<=.).(?=.*@)/', '*', $vendorEmail),
                    'expires_in_seconds' => 600,
                    'uname' => $vendor->UserName,
                    'token_ttl' => $tokenTTL,
                ], 'OTP sent for verification');
            }

            // Jika user sudah aktif dan MFA disabled → login langsung dan beri token
            Auth::guard('vendor')->login($vendor);
            auth('api')->login($isUserExist);

            $token = JWTAuth::fromUser($isUserExist);
            $tokenTTL = Auth::factory()->getTTL();
            $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

            $isUserExist->update([
                'is_login' => true,
                'last_login_at' => now(),
                'failed_login_count' => 0,
            ]);

            \App\Services\LoginLogService::log(
                $isUserExist->id,
                $vendor->UserName,
                'vendor',
                'PASSWORD',
                'SUCCESS',
                $request->ip(),
                $request->header('User-Agent'),
                null,
                null,
                null,
                now()
            );

            return ResponseFormatter::success([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => $tokenTTL * 60, // dalam detik untuk compatibility
                'expires_at' => $tokenExpiresAt, // timestamp ISO
                'type' => 'vendor',
                'user' => $vendor->VendorNo,
                'is_active' => true,
            ], 'Login success');
        }

        // Fallback: Login sebagai User biasa (demo)
        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            // Track failed login count for brute force logic
            $targetUser = User::where('username', $request->username)->first();
            if ($targetUser) {
                $count = $targetUser->failed_login_count + 1;
                $targetUser->update([
                    'failed_login_count' => $count,
                    'last_failed_login_at' => now(),
                ]);

                // Brute-force alert if threshold exceeded
                if ($count >= 5) {
                    try {
                        $url = AppModelsAppSetting::getValue('power_automate_email');
                        $alertData = [
                            'Title' => 'DocApp Alert: Brute Force Detection',
                            'AttchmentPath' => '',
                            'AttchmentName' => '',
                            'MsgBody' => "Pemberitahuan keamanan: Akun dengan username '{$request->username}' mendeteksi lebih dari 5x percobaan login gagal berturut-turut pada " . now()->toDateTimeString() . " dari IP " . $request->ip(),
                            'SendTo' => 'demo.user10@example.com',
                            'SendCC' => '',
                            'Key' => setting('power_automate_notification_key'),
                        ];
                        if (!empty($url)) {
                            \Illuminate\Support\Facades\Http::post($url, $alertData);
                        }
                    } catch (\Exception $e) {
                        Log::error('Failed to send brute force alert email: ' . $e->getMessage());
                    }
                }

                \App\Services\LoginLogService::log(
                    $targetUser->id,
                    $request->username,
                    $targetUser->roles && $targetUser->roles->name === 'vendor' ? 'vendor' : 'internal',
                    'PASSWORD',
                    'FAILED',
                    $request->ip(),
                    $request->header('User-Agent'),
                    'Invalid credentials entered'
                );
            } else {
                \App\Services\LoginLogService::log(
                    null,
                    $request->username,
                    null,
                    'PASSWORD',
                    'FAILED',
                    $request->ip(),
                    $request->header('User-Agent'),
                    'Non-existent username attempt'
                );
            }

            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        // Pastikan role ada, tentukan type berdasarkan role
        $userRole = $user->roles()->first();
        if (!$userRole) {
            // Assign default demo role
            $defaultRole = Role::where('slug', 'demo')->first();
            if ($defaultRole) {
                $user->roles()->sync([$defaultRole->id]);
                $userRole = $defaultRole;
            }
            $type = 'demo';
        } else {
              if ($userRole->slug === 'vendor') {
                $type = 'vendor';
            } elseif ($userRole->slug === 'system-admin') {
                $type = 'system-admin';
            } else {
                $type = 'demo';
            }
        }

        // Check MFA for internal user logging in with password (if configured)
        if ($user->mfa_enabled) {
            $otpToken = \App\Services\OtpMfaService::generateAndSendOtp($user);
            $tokenTTL = Auth::factory()->getTTL();

            \App\Services\LoginLogService::log(
                $user->id,
                $user->username,
                'internal',
                'PASSWORD+OTP',
                'OTP_SENT',
                $request->ip(),
                $request->header('User-Agent'),
                'MFA OTP sent to internal user'
            );

            return ResponseFormatter::success([
                'otp_required' => true,
                'otp_token' => $otpToken,
                'type' => $type,
                'is_active' => (bool)$user->is_active,
                'vendor_email' => preg_replace('/(?<=.).(?=.*@)/', '*', $user->email),
                'expires_in_seconds' => 600,
                'uname' => $user->username,
                'token_ttl' => $tokenTTL,
            ], 'OTP sent for verification');
        }

        // Login dan generate token
        auth('api')->login($user);
        $token = JWTAuth::fromUser($user);
        $tokenTTL = Auth::factory()->getTTL();
        $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

        $user->update([
            'is_login' => true,
            'last_login_at' => now(),
            'failed_login_count' => 0,
        ]);

        \App\Services\LoginLogService::log(
            $user->id,
            $user->username,
            'internal',
            'PASSWORD',
            'SUCCESS',
            $request->ip(),
            $request->header('User-Agent'),
            null,
            null,
            null,
            now()
        );

        return ResponseFormatter::success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $tokenTTL * 60,
            'expires_at' => $tokenExpiresAt, // timestamp ISO
            'type' => $type,
            'user' => $type === 'vendor' ? $user->username : $user->name,
            'is_active' => true,
        ], 'Login success');
    }

    public function updateActive(Request $request)
    {
        $auth = auth('api')->user();

        if ($auth) {
            $auth->update([
                'is_active' => false
            ]);
            return ResponseFormatter::success([
                'message' => 'Success',
            ], 'Success');
        }
    }

    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uname' => 'required|string',
            'otpValue' => 'required|numeric|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        $user = User::where('username', $request->uname)->first();

        if (! $user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Check if OTP exists
        if (! $user->otp || ! $user->otp_expires_at) {
            return response()->json(['error' => 'No OTP found. Please request a new one.'], 400);
        }

        // Ensure OTP values are clean strings for comparison
        $storedOtp = trim((string) $user->otp);
        $inputOtp = trim((string) $request->otpValue);

        // Debug logging - can be removed later
        Log::info('OTP Verification Debug', [
            'stored_otp' => $storedOtp,
            'stored_otp_length' => strlen($storedOtp),
            'input_otp' => $inputOtp,
            'input_otp_length' => strlen($inputOtp),
            'comparison_result' => ($storedOtp === $inputOtp),
            'user_id' => $user->id,
            'username' => $user->username,
        ]);

        // Verify OTP using Hash::check because OTP is stored as a bcrypt hash in database
        if (!\Illuminate\Support\Facades\Hash::check($inputOtp, $storedOtp)) {
            return response()->json(['error' => 'Invalid OTP code'], 401);
        }

        if (now()->greaterThan($user->otp_expires_at)) {
            return response()->json(['error' => 'OTP has expired. Please request a new one.'], 401);
        }

        // Get vendor information for response
        $vendor = Vendor::where('UserName', $request->uname)->first();
        $userIdentifier = $vendor ? $vendor->VendorNo : $user->username;

        auth('api')->login($user);

        $token = JWTAuth::fromUser($user);
        $tokenTTL = Auth::factory()->getTTL();
        $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

        // Clear OTP after success
        $user->update([
            'otp' => null,
            'otp_expires_at' => null,
            'is_login' => true,
            'is_active' => true,
            'last_login_at' => now(),
        ]);

        return ResponseFormatter::success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $tokenTTL * 60,
            'expires_at' => $tokenExpiresAt,
            'type' => 'vendor',
            'user' => $userIdentifier,
            'uname' => $user->username,
            'name' => $user->name,
        ], 'OTP verified successfully');
    }

    public function resendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uname' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        $user = User::where('username', $request->uname)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Get vendor information to get the correct email
        $vendor = Vendor::where('UserName', $request->uname)->first();

        if (!$vendor) {
            return response()->json(['error' => 'Vendor not found'], 404);
        }

        // Check if user can request OTP (prevent spam)
        if ($user->otp_expires_at && now()->diffInSeconds($user->otp_expires_at, false) > 540) {
            // If less than 1 minute passed since last OTP
            return response()->json([
                'error' => 'Please wait before requesting a new OTP'
            ], 429);
        }

        // Generate 6-digit OTP
        $otp = (string)rand(100000, 999999);
        $otpExpiresAt = now()->addMinutes(10); // expires in 10 minutes

        // Save OTP to user
        $user->update([
            'otp' => $otp,
            'otp_expires_at' => $otpExpiresAt,
        ]);

        $url = setting('power_automate_email');
        $msgBody = View::make('email.otp.verification_otp', [
            'otp' => $otp
        ])->render();

        $vendorEmail = $vendor->EmailPIC ?: $vendor->Email;

        // Send the approval notification to vendor's email
        $data = [
            'Title' => 'DocApp BAPP / BAST: Your OTP for Email Verification',
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            'SendTo' => $vendorEmail,
            'SendCC' => '',
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        if (! app()->environment('production')) {
            Log::info("=== NON-PRODUCTION OTP RESEND ===");
            Log::info("Env: " . app()->environment());
            Log::info("User: " . $user->username);
            Log::info("OTP Code (Resent): " . $otp);
            Log::info("=================================");

            return ResponseFormatter::success([
                'message' => 'OTP resent successfully (non-production, logged)',
                'otp_expires_at' => $otpExpiresAt->toISOString(),
                'vendor_email' => $vendorEmail
            ], 'OTP resent to your email (non-production, logged)');
        }

        try {
            if (!empty($url)) {
                Http::post($url, $data);
            } else {
                Log::error('Resend OTP Email URL is empty.');
            }
            return ResponseFormatter::success([
                'message' => 'OTP resent successfully',
                'otp_expires_at' => $otpExpiresAt->toISOString(),
                'vendor_email' => $vendorEmail
            ], 'OTP resent to your email');
        } catch (\Exception $e) {
            Log::error('Failed to resend OTP email: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to send OTP. Please try again later.'
            ], 500);
        }
    }


    public function me(Request $request)
    {
        $type = $request->type;

        if ($type === 'demo' || $type === 'system-admin' || $type === 'vendor') {
            return response()->json(auth('api')->user());
        }
    }

    public function logout(Request $request)
    {
        try {

             $auth = auth('api')->user();

            $user = User::where('username', $auth->username)->first();

            $user->update([
                'is_login' => false,
                'is_active' => true
            ]);
            // Invalidate the token
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json(['message' => 'Successfully logged out'], 200);
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            return response()->json(['error' => 'Failed to logout, please try again'], 500);
        }
    }

   public function refresh()
    {
        try {
            // Get the authenticated user
            $user = auth('api')->user();

            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            // Generate new token
            $newToken = JWTAuth::fromUser($user);
            $tokenTTL = Auth::factory()->getTTL();
            $tokenExpiresAt = now()->addMinutes($tokenTTL)->toISOString();

            // Update last activity
            $user->update([
                'last_login_at' => now()
            ]);

            return ResponseFormatter::success([
                'access_token' => $newToken,
                'token_type' => 'Bearer',
                'expires_in' => $tokenTTL * 60, // dalam detik
                'expires_at' => $tokenExpiresAt, // timestamp ISO
                'user' => $user->name
            ], 'Token refreshed successfully');
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            return response()->json(['error' => 'Could not refresh token'], 500);
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('api')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function department(Request $request)
    {
        $auth = auth('api')->user() ?? auth()->user();

        $query = MasterLookupValue::select('Text', 'Value')->where('Group', 'DeptGroup');

        // Filter based on authenticated user's department unless PM or ADMIN.
        // DeptId KOSONG (akun SSO baru) tidak difilter agar bisa memilih department.
        $authDept = strtoupper(trim($auth->DeptId ?? ''));
        if ($auth && $auth->id !== 1
            && strtolower(trim($auth->username ?? '')) !== 'admin'
            && $authDept !== 'PM' && $authDept !== 'ADMIN'
            && $authDept !== '') {
            $query->where('Value', $auth->DeptId);
        } else {
            // Optional explicit query parameter filters (e.g. ?dept_id=ENV or ?search=ENV)
            $deptFilter = $request->query('dept_id') ?? $request->query('deptId') ?? $request->query('dept');
            if ($deptFilter) {
                $query->where('Value', $deptFilter);
            } elseif ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('Value', 'like', '%' . $request->search . '%')
                      ->orWhere('Text', 'like', '%' . $request->search . '%');
                });
            }
        }

        $master = $query->get();

        return ResponseFormatter::success($master, 'Data berhasil ditampilkan');
    }

     public function company()
    {
        $master = MasterLookupValue::select('Text', 'Value')->where('Group', 'Company')->get();

        return ResponseFormatter::success($master, 'Data berhasil ditampilkan');
    }

    public function updateDepartment(Request $request)
    {
        // Hanya internal admin ATAU user yang mengubah department DIRINYA SENDIRI
        // (alur pertama kali login SSO: dialog pilih department).
        $auth = auth('api')->user();
        $isAdmin = $auth && (
            (int) $auth->id === 1
            || strtolower(trim($auth->username ?? '')) === 'admin'
            || in_array(strtoupper(trim($auth->DeptId ?? '')), ['PM', 'ADMIN'], true)
        );
        $isSelf = $auth && strcasecmp(trim((string) ($auth->username ?? '')), trim((string) $request->user)) === 0;

        if (! $isAdmin && ! $isSelf) {
            return response()->json(['error' => true, 'message' => 'Unauthorized. Admin only.'], 403);
        }

        $request->validate([
            'user' => 'required',
            'department' => 'required',
        ]);

        // Update the user's DeptId
        $user = User::where('username', $request->user)->firstOrFail();
        $user->DeptId = $request->department;
        $user->save();

        return response()->json(['message' => 'Department updated successfully']);
    }

    public function viewLoginVerification(Request $request)
    {

        // $user = User::where('username', 3100001665)->first();

        // // Generate 6-digit OTP
        // $otp = rand(100000, 999999);
        // $otpExpiresAt = Carbon::now()->addMinutes(10); // expires in 10 minutes

        // // Save OTP to user
        // $user->update([
        //     'otp' => $otp,
        //     'otp_expires_at' => $otpExpiresAt,
        // ]);


        // // dd($user);


        // $msgBody = View::make('email.otp.verification_otp', [
        //     'otp' => $user->otp
        // ])->render();

        // // Send the approval notification
        // $data = [
        //     'Title' => 'DocApp BAPP / BAST: Your OTP for Email Verification',
        //     'AttchmentPath' => '',
        //     'AttchmentName' => '',
        //     'MsgBody' => $msgBody,
        //     'SendTo' =>'demo.user11@example.com',
        //     'SendCC' => '',
        //     'Key' => setting('power_automate_notification_key'), // Key for security
        // ];

        // Http::post($url, $data);
        return Inertia::render('Auth/OtpVerification');
    }

     public function processApproval(Request $request)
    {
        try {
            $request->validate([
                'action' => 'required|in:approve,reject',
            ]);

            $decrypted = Crypt::decryptString($request->approval_token);
            $user = User::where('approval_token', $decrypted)->first();

            // Proses berdasarkan action
            if ($request->action === 'approve') {
                $user->is_active = true;
            } elseif ($request->action === 'reject') {
                $user->is_active = false;
            }

            $user->approval_token = null; // hapus token setelah dipakai
            $user->save();

            $user['department'] = MasterLookupValue::where('Group', 'DeptGroup')->where('Value', $user->DeptId)->first()->Text ?? null;

        $url = setting('power_automate_email');
        $msgBody = View::make('email.success_aktivasi', [
            'user' => $user,
        ])->render();

        // dd($emailTo);

        $data = [
            'Title' => 'Aktfivasi Email Demo',
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            // 'SendTo' => $emailTo->Text,
            'SendTo' => $user->email,
            'SendCC' => 'demo.user10@example.com',
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        if (! app()->environment('production')) {
            Log::info('Skip activation email (non-production)', [
                'env' => app()->environment(),
                'send_to' => $user->email,
            ]);
        } elseif (!empty($url)) {
            Http::post($url, $data);
        } else {
            Log::error('Activation email URL is empty.');
        }

            return ResponseFormatter::success($user,'Berhasil Aktivasi');
        } catch (\Exception $e) {
            Log::error('Approval processing error: '.$e->getMessage());

            return  ResponseFormatter::error('Berhasil Aktivasi');
        }
    }

     public function showActivationForm(Request $request)
    {
        try {
            $token = $request->token;
            if (!$token) {
                return Inertia::render('404', [
                    'message' => 'Token tidak ditemukan.'
                ]);
            }
            $decrypted = Crypt::decryptString($token);
            $user = User::where('approval_token', $decrypted)->firstOrFail();

            if (!$token) {
                return Inertia::render('404', [
                    'message' => 'Token tidak valid atau pengguna tidak ditemukan.'
                ]);
            }

            return Inertia::render('Auth/ApprovalActivasi', ['user' => $user]);
        } catch (\Exception $e) {
            return Inertia::render('Auth/ApprovalActivasi', ['error' => 'Token tidak valid.']);
        }
    }
}

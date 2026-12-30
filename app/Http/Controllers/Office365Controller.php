<?php

namespace App\Http\Controllers;

use App\Models\Office365;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Controller untuk otentikasi & perolehan token Office 365 (amc.apps / graph)
 * dengan pola yang sama seperti di modul proposal-api.
 */
class Office365Controller extends Controller
{
    /**
     * Redirect user ke halaman login Microsoft Azure OAuth2
     * Contoh: GET /getcode atau GET /getcode?purpose=graph
     */
    public function getcode(Request $request)
    {
        $purpose = $request->input('purpose', Office365::PURPOSE_GRAPH);
        $data = $request->id
            ? Office365::find($request->id)
            : (Office365::for($purpose) ?? Office365::for(Office365::PURPOSE_LOGIN) ?? Office365::first());

        if (! $data) {
            return response()->json(['error' => 'Konfigurasi Office 365 tidak ditemukan di tabel office365s.'], 404);
        }

        $clientId = $data->client_id;
        $tenantId = $data->tenant_id;
        $scope = $data->scope ?: 'openid profile email User.Read BrowserSiteLists.Read.All Files.Read Sites.Read.All Mail.Send offline_access';

        if (! str_contains($scope, 'offline_access')) {
            $scope .= ' offline_access';
        }

        // Gunakan redirect_uri dari DB atau override via query param jika disediakan
        $redirectUri = $request->input('redirect_uri', $data->redirect_uri ?: url('/office365'));

        $authUri = 'https://login.microsoftonline.com/'.$tenantId
            .'/oauth2/v2.0/authorize?client_id='.$clientId
            .'&scope='.urlencode($scope)
            .'&redirect_uri='.urlencode($redirectUri)
            .'&response_type=code'
            .'&prompt=select_account';

        Log::info('Office365Controller@getcode: redirecting to Microsoft login', [
            'office365_id' => $data->id,
            'purpose'      => $data->purpose,
            'redirect_uri' => $redirectUri,
        ]);

        return redirect($authUri);
    }

    /**
     * Callback handler setelah login Microsoft berhasil
     * Menerima 'code' lalu menukarnya dengan access_token & refresh_token
     * Contoh: GET /office365?code=...
     */
    public function index(Request $request)
    {
        if ($request->has('error')) {
            $errDesc = $request->input('error_description', $request->input('error'));
            Log::error('Office365Controller@index: Microsoft login error', ['error' => $errDesc]);

            return response("<div style='font-family:sans-serif;max-width:600px;margin:50px auto;padding:24px;border:1px solid #f87171;border-radius:8px;background:#fef2f2;'>
                <h3 style='color:#dc2626;'>❌ Login Office 365 Gagal</h3>
                <p><strong>Pesan error:</strong> ".htmlspecialchars($errDesc)."</p>
                <p><a href='/getcode'>Coba Login Ulang</a></p>
            </div>", 400, ['Content-Type' => 'text/html']);
        }

        $code = $request->input('code');
        if (empty($code)) {
            return response()->json(['error' => 'Authorization code tidak ditemukan di URL callback.'], 400);
        }

        $purpose = $request->input('purpose', Office365::PURPOSE_GRAPH);
        $data = $request->id
            ? Office365::find($request->id)
            : (Office365::for($purpose) ?? Office365::for(Office365::PURPOSE_LOGIN) ?? Office365::first());

        if (! $data) {
            return response()->json(['error' => 'Konfigurasi Office 365 tidak ditemukan di database.'], 404);
        }

        $tenantId = $data->tenant_id;
        $url = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
        $redirectUri = $request->input('redirect_uri', $data->redirect_uri ?: url('/office365'));

        $scope = $data->scope ?: 'openid profile email User.Read BrowserSiteLists.Read.All Files.Read Sites.Read.All Mail.Send offline_access';
        if (! str_contains($scope, 'offline_access')) {
            $scope .= ' offline_access';
        }

        $paramPost = [
            'client_id'     => $data->client_id,
            'client_secret' => $data->client_secret,
            'scope'         => $scope,
            'code'          => $code,
            'redirect_uri'  => $redirectUri,
            'grant_type'    => 'authorization_code',
        ];

        $response = Http::asForm()->post($url, $paramPost);

        if ($response->successful()) {
            $dataResult = $response->json();
            $accessToken = $dataResult['access_token'] ?? null;
            $refreshToken = $dataResult['refresh_token'] ?? $data->refresh_token;
            $expiresIn = $dataResult['expires_in'] ?? 3600;
            $expiresAt = now()->addSeconds($expiresIn);

            $data->update([
                'code'          => $code,
                'session_state' => $request->input('session_state'),
                'access_token'  => $accessToken,
                'refresh_token' => $refreshToken,
                'expires_at'    => $expiresAt,
            ]);

            Log::info('Office365Controller@index: token updated successfully', [
                'id'         => $data->id,
                'purpose'    => $data->purpose,
                'expires_at' => (string) $expiresAt,
            ]);

            return response("<div style='font-family:sans-serif;max-width:600px;margin:50px auto;padding:24px;border:1px solid #86efac;border-radius:8px;background:#f0fdf4;'>
                <h2 style='color:#16a34a;margin-top:0;'>✅ Login Office 365 (amc.apps) Berhasil!</h2>
                <p>Token telah berhasil diperbarui dan disimpan ke database:</p>
                <ul style='color:#333;line-height:1.6;'>
                    <li><strong>ID Record:</strong> {$data->id}</li>
                    <li><strong>Purpose:</strong> {$data->purpose}</li>
                    <li><strong>Expired Pada:</strong> {$expiresAt} (".ceil($expiresIn / 60)." menit ke depan)</li>
                </ul>
                <p style='color:#666;font-size:14px;'>Scheduler refresh token <code>app:refresh-token365</code> akan otomatis menjaga token ini tetap aktif.</p>
                <div style='margin-top:20px;'>
                    <a href='/' style='background:#16a34a;color:#fff;padding:8px 16px;text-decoration:none;border-radius:4px;'>Kembali ke Dashboard</a>
                </div>
            </div>", 200, ['Content-Type' => 'text/html']);
        }

        $errorResult = $response->json();
        Log::error('Office365Controller@index: failed to exchange code for token', ['response' => $errorResult]);

        return response()->json([
            'status'  => 'error',
            'message' => 'Gagal menukar code dengan access token dari Microsoft.',
            'error'   => $errorResult,
        ], $response->status());
    }
}

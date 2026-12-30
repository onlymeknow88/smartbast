<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Office365;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use League\OAuth2\Client\Provider\GenericProvider;

/**
 * Route khusus untuk consent scope SharePoint (purpose=graph).
 *
 * Login SSO user biasa (mis. demo.user7@example.com) TIDAK melewati sini —
 * mereka login via /auth/azure dengan scope minimal (User.Read) sehingga
 * tidak kena "Need admin approval / AADSTS65001".
 *
 * Alur yang benar (public, tanpa login aplikasi):
 *  1. Buka GET /sharepoint/connect di browser
 *  2. Pilih akun admin Microsoft saat prompt + consent (sekali saja)
 *  3. Token tersimpan di baris office365s purpose=graph
 *  4. printPDF / viewFile / downloadFile memakai token graph tersebut
 *     untuk semua user (cek GET /sharepoint/status)
 */
class SharePointConnectController extends Controller
{
    /**
     * Scope default bila kolom scope baris graph kosong.
     * (Seharusnya terisi dari DB: openid profile email User.Read
     * BrowserSiteLists.Read.All Files.Read Sites.Read.All Mail.Send)
     */
    private const FALLBACK_SCOPE = 'openid profile email User.Read BrowserSiteLists.Read.All Files.Read Sites.Read.All Mail.Send';

    private function graphConfig(): ?Office365
    {
        return Office365::for(Office365::PURPOSE_GRAPH);
    }

    private function scopesFor(Office365 $conf): string
    {
        $parts = array_values(array_unique(array_filter(preg_split('/\s+/', trim((string) ($conf->scope ?? '')) ?: self::FALLBACK_SCOPE))));
        if (! in_array('offline_access', $parts, true)) {
            $parts[] = 'offline_access';
        }

        return implode(' ', $parts);
    }

    private function provider(Office365 $conf): GenericProvider
    {
        return new GenericProvider([
            'clientId'                => $conf->client_id,
            'clientSecret'            => $conf->client_secret,
            'redirectUri'             => $conf->redirect_uri,
            'urlAuthorize'            => 'https://login.microsoftonline.com/'.$conf->tenant_id.'/oauth2/v2.0/authorize',
            'urlAccessToken'          => 'https://login.microsoftonline.com/'.$conf->tenant_id.'/oauth2/v2.0/token',
            'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
            'scopes'                  => $this->scopesFor($conf),
        ]);
    }

    /**
     * Ambil scp/roles dari JWT tanpa membocorkan token ke log/response.
     */
    private function resolveUser(Request $request)
    {
        try {
            if ($jwtUser = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate()) {
                return $jwtUser;
            }
        } catch (\Throwable $ignored) {
        }

        foreach (['api', 'web', 'vendor'] as $guard) {
            try {
                if ($u = auth($guard)->user()) {
                    return $u;
                }
            } catch (\Throwable $ignored) {
            }
        }

        try {
            if ($u = auth()->user()) {
                return $u;
            }
        } catch (\Throwable $ignored) {
        }

        return null;
    }

    /**
     * Ambil scp/roles dari JWT tanpa membocorkan token ke log/response.
     */
    private function decodeTokenScopes(?string $jwt): mixed
    {
        try {
            if (! $jwt) {
                return null;
            }
            $parts = explode('.', $jwt);
            if (count($parts) !== 3) {
                return null;
            }
            $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);

            return $payload['scp'] ?? ($payload['roles'] ?? null);
        } catch (\Throwable $ignored) {
            return null;
        }
    }

    private function hasSharePointScope(mixed $scopes): bool
    {
        $flat = is_array($scopes) ? implode(' ', $scopes) : (string) ($scopes ?? '');

        return (bool) preg_match('/Sites\.Read|Files\.Read|BrowserSiteLists/i', $flat);
    }

    /**
     * Mulai flow consent SharePoint. TERBUKA tanpa login aplikasi — cukup buka
     * di browser, pilih akun admin Microsoft saat prompt, consent, selesai.
     * Microsoft sendiri yang menolak (AADSTS65001) bila akun yang dipakai
     * bukan admin / belum ada admin consent; token hanya tersimpan bila
     * Microsoft mengembalikan code valid.
     * GET /sharepoint/connect
     */
    public function connect(Request $request)
    {
        return $this->startConsent($this->resolveUser($request));
    }

    private function startConsent($user)
    {
        $conf = $this->graphConfig();
        if (! $conf || empty($conf->client_id) || empty($conf->tenant_id) || empty($conf->redirect_uri)) {
            Log::error('SharePointConnect: graph row not configured', [
                'has_row' => (bool) $conf,
                'has_client_id' => ! empty($conf?->client_id),
                'has_tenant_id' => ! empty($conf?->tenant_id),
                'has_redirect_uri' => ! empty($conf?->redirect_uri),
            ]);

            return response()->json(['error' => 'Konfigurasi SharePoint (purpose=graph) belum lengkap di tabel office365s. Cek /sharepoint/status lalu lengkapi kolom client_id, tenant_id, redirect_uri (dan pastikan redirect_uri terdaftar di Entra ID > App registrations > Authentication).'], 503);
        }

        $provider = $this->provider($conf);
        $authUrl = $provider->getAuthorizationUrl(['prompt' => 'select_account']);
        $cookie = Cookie::make('oauth2state', $provider->getState(), 5);

        Log::info('SharePointConnect: consent initiated', [
            'by' => $user->username ?? null,
            'graph_row_id' => $conf->id,
            'scopes' => $this->scopesFor($conf),
            'redirect_uri' => $conf->redirect_uri,
        ]);

        return redirect($authUrl)->withCookie($cookie);
    }

    /**
     * Callback OAuth dari Microsoft. Publik (dipanggil Microsoft tanpa JWT,
     * diamankan via state cookie). Hanya mengupdate baris purpose=graph —
     * baris purpose=login TIDAK pernah disentuh.
     * GET /api/oauth2/callback & GET /sharepoint/callback
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $desc = (string) ($request->input('error_description', '') ?: $request->input('error', ''));
            Log::warning('SharePointConnect: Microsoft returned error', [
                'error' => $request->input('error'),
                'error_description' => substr($desc, 0, 500),
            ]);

            return response()->json([
                'error' => 'Microsoft menolak consent. Minta admin tenant demo.com untuk Grant admin consent di Entra ID > App registrations > DEMO-APP-Production > API permissions, lalu ulangi dari /admin/sharepoint/connect.',
                'detail' => substr($desc, 0, 300),
            ], 403);
        }

        $state = $request->cookie('oauth2state');
        if (empty($request->state) || $request->state !== $state) {
            Log::warning('SharePointConnect: invalid state', [
                'has_state_param' => ! empty($request->state),
                'has_state_cookie' => ! empty($state),
                'callback_host' => $request->getHost(),
            ]);

            return response()->json(['error' => 'Invalid state. Ulangi dari /sharepoint/connect (state hanya berlaku 5 menit, jangan buka connect dua kali).'], 400);
        }

        $code = $request->query('code') ?? $request->input('code');
        if (empty($code)) {
            return response()->json(['error' => 'Authorization code is missing.'], 400);
        }

        $conf = $this->graphConfig();
        if (! $conf) {
            return response()->json(['error' => 'Konfigurasi SharePoint (purpose=graph) tidak ditemukan di tabel office365s.'], 503);
        }

        try {
            $provider = $this->provider($conf);
            $accessToken = $provider->getAccessToken('authorization_code', ['code' => $code]);

            $scopes = $this->decodeTokenScopes($accessToken->getToken());

            // Best-effort: catat akun admin yang consent (jangan gagalkan flow bila /me ditolak).
            $consentedBy = null;
            try {
                $owner = $provider->getResourceOwner($accessToken)->toArray();
                $consentedBy = $owner['mail'] ?? ($owner['userPrincipalName'] ?? null);
            } catch (\Throwable $e) {
                Log::warning('SharePointConnect: getResourceOwner failed (non-fatal)', ['error' => $e->getMessage()]);
            }

            $conf->update([
                'access_token'  => $accessToken->getToken(),
                'refresh_token' => $accessToken->getRefreshToken() ?: $conf->refresh_token,
                'expires_at'    => now()->addSeconds(max($accessToken->getExpires() - time(), 0)),
            ]);

            Log::info('SharePointConnect: graph token updated', [
                'graph_row_id' => $conf->id,
                'consented_by' => $consentedBy,
                'scopes_granted' => $scopes,
                'has_sharepoint_scope' => $this->hasSharePointScope($scopes),
            ]);

            return response()->json([
                'message' => 'SharePoint connected. Token purpose=graph tersimpan, printPDF/viewFile/downloadFile aktif kembali.',
                'purpose' => Office365::PURPOSE_GRAPH,
                'consented_by' => $consentedBy,
                'scopes_granted' => $scopes,
                'has_sharepoint_scope' => $this->hasSharePointScope($scopes),
                'expires_at' => $conf->fresh()->expires_at,
            ]);
        } catch (\League\OAuth2\Client\Provider\Exception\IdentityProviderException $e) {
            $msg = $e->getMessage();
            Log::error('SharePointConnect: token exchange failed', ['error' => $msg]);
            $needsConsent = str_contains(strtolower($msg), 'aadsts65001')
                || str_contains(strtolower($msg), 'aadsts90094')
                || str_contains(strtolower($msg), 'admin approval');

            return response()->json([
                'error' => $needsConsent
                    ? 'Need admin approval: akun yang dipakai bukan admin / admin consent belum di-grant. Login dengan akun admin tenant lalu ulangi, atau Grant admin consent di Entra ID.'
                    : 'Failed to retrieve access token: '.substr($msg, 0, 300),
            ], $needsConsent ? 403 : 400);
        }
    }

    /**
     * Kesehatan token SharePoint tanpa membocorkan token. Terbuka (read-only).
     * GET /admin/sharepoint/status & GET /sharepoint/status
     */
    public function status(Request $request)
    {
        $graph = $this->graphConfig();
        $login = Office365::for(Office365::PURPOSE_LOGIN);

        $scopes = $this->decodeTokenScopes($graph?->access_token);
        $expiresAt = $graph?->expires_at ? \Carbon\Carbon::parse($graph->expires_at) : null;
        $isExpired = $expiresAt ? now()->gte($expiresAt) : null;
        $ok = (bool) $graph && ! $isExpired && $this->hasSharePointScope($scopes);

        $data = [
            'graph' => [
                'configured' => (bool) $graph,
                'row_id' => $graph?->id,
                'db_scope' => $graph?->scope,
                'redirect_uri' => $graph?->redirect_uri,
                'client_configured' => ! empty($graph?->client_id) && ! empty($graph?->client_secret),
                'expires_at' => $graph?->expires_at ? (string) $graph->expires_at : null,
                'is_expired' => $isExpired,
                'has_refresh_token' => ! empty($graph?->refresh_token),
                'token_scopes' => $scopes,
                'has_sharepoint_scope' => $this->hasSharePointScope($scopes),
            ],
            'login' => [
                'row_id' => $login?->id,
                'expires_at' => $login?->expires_at ? (string) $login->expires_at : null,
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        $badge = $ok
            ? '<p style="color:#15803d;background:#dcfce7;padding:8px 12px;border-radius:6px">OK — token SharePoint sehat, printPDF/viewFile/downloadFile aktif.</p>'
            : '<p style="color:#b91c1c;background:#fee2e2;padding:8px 12px;border-radius:6px">BELUM OK — klik <a href="connect">connect</a> dan consent dengan akun admin Microsoft.</p>';
        $row = fn ($k, $v) => '<tr><td style="padding:6px 10px;color:#64748b">'.e($k).'</td><td style="padding:6px 10px">'.e(is_scalar($v) ? (string) $v : json_encode($v)).'</td></tr>';
        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>SharePoint Status</title></head><body style="font-family:sans-serif;background:#f1f5f9;padding:5vh 16px;margin:0">'
            .'<div style="max-width:640px;margin:0 auto;background:#fff;padding:24px;border-radius:10px;box-shadow:0 2px 12px rgba(0,0,0,.1)">'
            .'<h3 style="margin:0 0 12px">SharePoint Status</h3>'.$badge
            .'<table style="border-collapse:collapse;font-size:13px">'
            .$row('configured', $data['graph']['configured'] ? 'ya' : 'tidak')
            .$row('row_id', $data['graph']['row_id'] ?? '-')
            .$row('expires_at', $data['graph']['expires_at'] ?? '-')
            .$row('is_expired', $data['graph']['is_expired'] === null ? '-' : ($data['graph']['is_expired'] ? 'ya' : 'tidak'))
            .$row('has_refresh_token', $data['graph']['has_refresh_token'] ? 'ya' : 'tidak')
            .$row('token_scopes', $data['graph']['token_scopes'])
            .$row('has_sharepoint_scope', $data['graph']['has_sharepoint_scope'] ? 'ya' : 'tidak')
            .$row('redirect_uri', $data['graph']['redirect_uri'] ?? '-')
            .'</table><p style="font-size:13px"><a href="connect">→ Connect / re-consent</a></p></div></body></html>';

        return response($html)->header('Content-Type', 'text/html');
    }
}

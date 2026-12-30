<?php

namespace App\Services;

use App\Models\Office365;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use League\OAuth2\Client\Provider\GenericProvider;

class Office365TokenService
{
    /**
     * Ambil access_token aktif untuk suatu purpose.
     * Otomatis refresh bila token expired / akan expired < 5 menit.
     */
    public function getToken(string $purpose = Office365::PURPOSE_GRAPH): ?string
    {
        $office365 = Office365::for($purpose) ?? Office365::for(Office365::PURPOSE_LOGIN);

        if (! $office365 || empty($office365->access_token)) {
            Log::warning("Office365TokenService: no active token for purpose '{$purpose}'");

            return null;
        }

        $expiresAt = $office365->expires_at ? Carbon::parse($office365->expires_at) : null;

        if ($expiresAt && now()->gte($expiresAt->copy()->subMinutes(5))) {
            $this->refresh($office365);

            return $office365->fresh()->access_token ?? $office365->access_token;
        }

        return $office365->access_token;
    }

    /**
     * Refresh satu baris token via refresh_token grant dan update baris yang sama
     * (bukan membuat baris baru).
     */
    public function refresh(Office365 $office365): bool
    {
        if (empty($office365->refresh_token)) {
            Log::error('Office365TokenService: no refresh_token available', ['id' => $office365->id]);

            return false;
        }

        try {
            $provider = new GenericProvider([
                'clientId'                => $office365->client_id,
                'clientSecret'            => $office365->client_secret,
                'redirectUri'             => $office365->redirect_uri,
                'urlAuthorize'            => 'https://login.microsoftonline.com/'.$office365->tenant_id.'/oauth2/v2.0/authorize',
                'urlAccessToken'          => 'https://login.microsoftonline.com/'.$office365->tenant_id.'/oauth2/v2.0/token',
                'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
                'scopes'                  => $office365->scope.' offline_access',
            ]);

            $newToken = $provider->getAccessToken('refresh_token', [
                'refresh_token' => $office365->refresh_token,
            ]);

            $expiresIn = $newToken->getExpires() - time();
            $office365->update([
                'access_token'  => $newToken->getToken(),
                'refresh_token' => $newToken->getRefreshToken() ?: $office365->refresh_token,
                // Pakai now()+expires_in agar konsisten dengan timezone app (Asia/Jakarta),
                // bukan createFromTimestamp yang rawan mismatch UTC/WIB.
                'expires_at'    => now()->addSeconds(max($expiresIn, 0)),
            ]);

            Log::info('Office365TokenService: token refreshed', [
                'id'      => $office365->id,
                'purpose' => $office365->purpose,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Office365TokenService: refresh failed', [
                'id'      => $office365->id,
                'purpose' => $office365->purpose,
                'error'   => $e->getMessage(),
            ]);

            return false;
        }
    }
}

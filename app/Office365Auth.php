<?php

namespace App;

use League\OAuth2\Client\Provider\GenericProvider;
use App\Models\Office365;

class Office365Auth
{
    protected $provider;

    public function __construct()
    {
        $Office365 = Office365::for(Office365::PURPOSE_GRAPH);
        $this->provider = new GenericProvider([
            'clientId'                => $Office365->client_id ,
            'clientSecret'            => $Office365->client_secret,
            'redirectUri'             => $Office365->redirect_uri,
            'urlAuthorize'            => 'https://login.microsoftonline.com/'. $Office365->tenant_id.'/oauth2/v2.0/authorize',
            'urlAccessToken'          => 'https://login.microsoftonline.com/'. $Office365->tenant_id.'/oauth2/v2.0/token',
            // 'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
            'scopes'                  => $Office365->scope ,
        ]);
    }

    public function getProvider()
    {
        return $this->provider;
    }

    public function handleCallback($code)
    {
        $accessToken = $this->provider->getAccessToken('authorization_code', [
            'code' => $code,
        ]);

        // Selalu update baris graph yang sama — JANGAN create baris baru
        // (create baru membuat ID hardcoded / referensi lain basi).
        Office365::updateOrCreate(
            ['purpose' => Office365::PURPOSE_GRAPH],
            [
                'access_token'  => $accessToken->getToken(),
                'refresh_token' => $accessToken->getRefreshToken(),
                'expires_at'    => now()->addSeconds($accessToken->getExpires()),
            ]
        );

        return $accessToken;
    }
}

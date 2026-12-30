<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Office365;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use League\OAuth2\Client\Provider\GenericProvider;

class Office365Controller extends Controller
{
    protected $provider;
    public function __construct()
    {
        // Baris graph sudah dihapus (app tidak dipakai lagi) — provider tetap
        // dibangun agar class tidak fatal, tapi endpoint-nya akan gagal otentikasi.
        $Office365 = Office365::for(Office365::PURPOSE_GRAPH) ?? new Office365();
        $this->provider = new GenericProvider([
            'clientId'                => $Office365->client_id,
            'clientSecret'            => $Office365->client_secret,
            'redirectUri'             => $Office365->redirect_uri,
            'urlAuthorize'            => 'https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/authorize',
            'urlAccessToken'          => 'https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/token',
            'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
            'scopes'                  => $Office365->scope . ' offline_access',
        ]);
    }

    public function redirectToProvider(Request $request)
    {
        $authorizationUrl = $this->provider->getAuthorizationUrl();
        // Store the state in an encrypted cookie
        $state = $this->provider->getState();
        $cookie = Cookie::make('oauth2state', $state, 5); // 5 minutes expiration

        // Redirect to the authorization URL
        return redirect($authorizationUrl)->withCookie($cookie);
    }

    public function handleProviderCallback(Request $request)
    {
        // Retrieve the state from the encrypted cookie
        $state = $request->cookie('oauth2state');

        // Validate the state
        if (empty($request->state) || $request->state !== $state) {
            return response()->json(['error' => 'Invalid state'], 400);
        }

        try {

            $code = $request->query('code');

            if (!empty($code)) {
                // Get the access token
                $accessToken = $this->provider->getAccessToken('authorization_code', [
                    'code' =>  $code,
                ]);

                // dd($accessToken);


                $Office365 = Office365::for(Office365::PURPOSE_GRAPH);

                if (! $Office365) {
                    return response()->json(['error' => 'Graph app no longer configured.'], 503);
                }

                // Get the resource owner (user details)
                $resourceOwner = $this->provider->getResourceOwner($accessToken);
                $userDetails = $resourceOwner->toArray();

                // $expires_at = now()->addSeconds($accessToken->getExpires());
                $expires_at = Carbon::createFromTimestamp($accessToken->getExpires())->toDateTimeString();

                $Office365->update([
                    'access_token' => $accessToken->getToken(),
                    'refresh_token' => $accessToken->getRefreshToken(),
                    'expires_at' =>  $expires_at,
                ]);

                // Return the access token and user details as a JSON response
                    return response()->json(['message' => 'Callback handled successfully.']);
                // return response()->json([
                //     // 'access_token' => $accessToken->getToken(),
                //     // 'refresh_token' => $accessToken->getRefreshToken(),
                //     'expires' => $expires_at,
                //     // 'user' => $userDetails,
                // ]);
            }

        } catch (\League\OAuth2\Client\Provider\Exception\IdentityProviderException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}

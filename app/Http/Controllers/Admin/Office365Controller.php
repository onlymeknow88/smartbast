<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Office365Auth;
use App\Models\Office365;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use League\OAuth2\Client\Provider\GenericProvider;

class Office365Controller extends Controller
{
    protected $provider;
    public function __construct()
    {
        // Cari konfigurasi Office365 untuk GRAPH atau LOGIN (ID 4) sebagai fallback
        $Office365 = Office365::for(Office365::PURPOSE_GRAPH)
            ?? Office365::for(Office365::PURPOSE_LOGIN)
            ?? new Office365();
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


                $Office365 = Office365::for(Office365::PURPOSE_GRAPH)
                    ?? Office365::for(Office365::PURPOSE_LOGIN);

                if (! $Office365) {
                    return response()->json(['error' => 'Office 365 app not configured.'], 503);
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

    public function refreshToken()
    {
        $Office365 = Office365::for(Office365::PURPOSE_GRAPH)
            ?? Office365::for(Office365::PURPOSE_LOGIN);

        if (! $Office365) {
            return response()->json(['error' => 'Office 365 app not configured.'], 503);
        }

        $provider = new GenericProvider([
            'clientId'                => $Office365->client_id,
            'clientSecret'            => $Office365->client_secret,
            'redirectUri'             => $Office365->redirect_uri,
            'urlAuthorize'            => 'https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/authorize',
            'urlAccessToken'          => 'https://login.microsoftonline.com/' . $Office365->tenant_id . '/oauth2/v2.0/token',
            'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
            'scopes'                  => $Office365->scope . ' offline_access',
        ]);


        if (!$Office365) {
            \Log::error('No Office 365 token found in the database.');
            return;
        }

        if (!$Office365->expires_at instanceof \Carbon\Carbon) {
            $Office365->expires_at = Carbon::parse($Office365->expires_at);
        }


        // Check if the token has expired
        // if (Carbon::now()->greaterThanOrEqualTo($Office365->expires_at)) {
        try {
            // Refresh the token
            $newAccessToken = $provider->getAccessToken('refresh_token', [
                'refresh_token' => $Office365->refresh_token,
            ]);


            $expires_at = Carbon::createFromTimestamp($newAccessToken->getExpires())->toDateTimeString();
            // Update the token record
            $Office365->update([
                'access_token'  => $newAccessToken->getToken(),
                'refresh_token' => $newAccessToken->getRefreshToken(),
                'expires_at'    => $expires_at,
            ]);

            \Log::info('Office 365 token refreshed successfully.');
        } catch (\Exception $e) {
            \Log::error('Failed to refresh Office 365 token: ' . $e->getMessage());
        }
        // } else {
        //     \Log::info('Office 365 token is still valid.');
        // }
    }

}

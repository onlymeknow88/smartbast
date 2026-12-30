<?php

namespace App\Http\Middleware;

use App\Models\Menu;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;
use Tymon\JWTAuth\Facades\JWTAuth;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Resolve the authenticated user from JWT token in Authorization header.
     * $request->user() relies on session (web guard) which is not used here —
     * the app uses JWT stored in localStorage and sent via Authorization header.
     */
    protected function resolveJwtUser(): ?\App\Models\User
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            return $user instanceof \App\Models\User ? $user : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function share(Request $request): array
    {
        $user = $this->resolveJwtUser();

        return [
            ...parent::share($request),
            'app_env' => app()->environment(),
            'auth' => [
                'user' => $user,
                'is_system_admin' => fn () => $user
                    ? $user->roles()->where('slug', 'system-admin')->exists()
                    : false,
                'user_type' => fn () => $user
                    ? ($user->roles()->where('slug', 'system-admin')->exists()
                        ? 'system-admin'
                        : $user->type ?? 'demo')
                    : 'demo',
            ],
            'menus' => fn () => Menu::where('is_active', true)
                ->orderBy('type')
                ->orderBy('order')
                ->get(),
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}


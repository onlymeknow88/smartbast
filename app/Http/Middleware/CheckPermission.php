<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     * Usage: middleware('permission:menu_name,action')
     * Example: middleware('permission:demo.dashboard,can_view')
     */
    public function handle(Request $request, Closure $next, string $menuName, string $action = 'can_view'): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // System Admin role has full access to everything
        $isSystemAdmin = $user->roles()->where('slug', 'system-admin')->exists();
        if ($isSystemAdmin) {
            return $next($request);
        }

        // Check permission via role_permissions
        $hasPermission = $user->roles()
            ->whereHas('permissions', function ($q) use ($menuName, $action) {
                $q->whereHas('menu', fn($mq) => $mq->where('name', $menuName))
                  ->where($action, true);
            })
            ->exists();

        if (!$hasPermission) {
            return response()->json([
                'error'   => 'Forbidden',
                'message' => "You do not have '{$action}' permission for '{$menuName}'.",
            ], 403);
        }

        return $next($request);
    }
}

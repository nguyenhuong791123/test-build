<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!in_array($user->role, $roles)) {
                return response()->json(['message' => 'アクセス権限がありません'], 403);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => '認証が必要です'], 401);
        }

        return $next($request);
    }
}
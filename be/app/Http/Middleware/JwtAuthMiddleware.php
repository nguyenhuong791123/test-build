<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json(['message' => '認証が必要です'], 401);
            }
        } catch (TokenExpiredException $e) {
            return response()->json(['message' => 'トークンの有効期限が切れました'], 401);
        } catch (TokenInvalidException $e) {
            return response()->json(['message' => 'トークンが無効です'], 401);
        } catch (JWTException $e) {
            return response()->json(['message' => 'トークンが見つかりません'], 401);
        }

        return $next($request);
    }
}
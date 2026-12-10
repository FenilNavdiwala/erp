<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateJwtOrSession
{
    /**
     * Require a valid Bearer JWT for /api/* requests; accept browser session for web routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            $token = $request->bearerToken();
            if (is_string($token) && str_contains($token, '.')) {
                $user = JwtService::authenticate($token);
                if ($user) {
                    Auth::shouldUse('web');
                    Auth::guard('web')->setUser($user);
                    $request->setUserResolver(fn () => $user);

                    return $next($request);
                }
            }

            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated. Valid JWT token is required.',
                'data' => null,
            ], 401);
        }

        if (Auth::check()) {
            return $next($request);
        }

        $token = $request->bearerToken();
        if (is_string($token) && str_contains($token, '.')) {
            $user = JwtService::authenticate($token);
            if ($user) {
                Auth::shouldUse('web');
                Auth::guard('web')->setUser($user);
                $request->setUserResolver(fn () => $user);

                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        return redirect()->guest(route('login'));
    }
}

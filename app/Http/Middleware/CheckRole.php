<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized or account inactive.'], 403);
            }
            return redirect()->route('login');
        }

        $requiresSuperAdminOnly = in_array('superadmin', $roles, true) && !in_array('admin', $roles, true);
        if ($requiresSuperAdminOnly) {
            if (!$user->hasRole('superadmin')) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Forbidden: Role not authorized.'], 403);
                }
                abort(403, 'You do not have the required role to access this area.');
            }

            return $next($request);
        }

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin') && !$user->hasRole($roles)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden: Role not authorized.'], 403);
            }
            abort(403, 'You do not have the required role to access this area.');
        }

        return $next($request);
    }
}

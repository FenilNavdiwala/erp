<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized or account inactive.'], 403);
            }
            return redirect()->route('login')->withErrors(['email' => 'Unauthorized access.']);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        $needed = implode(', ', $permissions);
        if ($request->expectsJson()) {
            return response()->json(['message' => "Forbidden: Missing permission [{$needed}]."], 403);
        }
        abort(403, "You do not have permission to access this resource ({$needed}).");
    }
}

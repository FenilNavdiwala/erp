<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\JwtService;
use App\Services\SvgCaptcha;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show Web Login Form
     */
    public function showLogin(): View|Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
    }

    /**
     * SVG captcha image for the web login form.
     */
    public function captcha(): Response
    {
        return response(SvgCaptcha::issue(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Handle Login (Web & API)
     */
    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $rules = [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];

        if (!$request->wantsJson() && !$request->is('api/*')) {
            $rules['captcha'] = ['required', 'string'];
        }

        $credentials = $request->validate($rules);

        if (!$request->wantsJson() && !$request->is('api/*') && !SvgCaptcha::matches($credentials['captcha'] ?? null)) {
            throw ValidationException::withMessages([
                'captcha' => ['The security code is incorrect. Please try again.'],
            ]);
        }

        unset($credentials['captcha']);

        $user = User::with('role.permissions')->where('email', $credentials['email'])->first();

        if (!$user || !$user->can_login || !$user->password || !Hash::check($credentials['password'], $user->password)) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return ApiResponse::error(
                    'The provided credentials do not match our records.',
                    401,
                    ['email' => ['The provided credentials do not match our records.']]
                );
            }
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        if (!$user->is_active) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return ApiResponse::error(
                    'Your account has been deactivated. Please contact administrator.',
                    403
                );
            }
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated. Please contact administrator.'],
            ]);
        }

        // Session login for the browser. API clients that call /api/auth/login
        // have no session; they authenticate later with the JWT.
        Auth::shouldUse('web');
        Auth::guard('web')->setUser($user);

        if ($request->hasSession()) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
        }

        $issued = JwtService::issue($user);
        if ($request->hasSession()) {
            $request->session()->put('api_token', $issued['token']);
            $request->session()->put('payload_key', $issued['payload_key']);
            $request->session()->put('api_jti', $issued['jti']);
        }

        // Log audit
        AuditService::log(
            action: 'login',
            module: 'auth',
            recordType: User::class,
            recordId: $user->id,
            newValues: ['email' => $user->email, 'time' => now()->toIso8601String()]
        );

        if ($request->wantsJson() || $request->is('api/*')) {
            return ApiResponse::success([
                'token_type' => 'Bearer',
                'token' => $issued['token'],
                'expires_in' => $issued['expires_in'],
                'payload_key' => $issued['payload_key'],
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role ? [
                        'id' => $user->role->id,
                        'name' => $user->role->name,
                        'display_name' => $user->role->display_name,
                    ] : null,
                    'permissions' => $user->role?->permissions->pluck('name')->toArray() ?? [],
                ],
            ], 'Login successful', 200);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Handle Logout
     */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($request->hasSession()) {
            JwtService::revoke($request->session()->get('api_jti'));
            $request->session()->forget(['api_token', 'payload_key', 'api_jti']);
        }

        // If authenticated via Bearer token
        if ($bearer = $request->bearerToken()) {
            JwtService::revokeBearer($bearer);
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($bearer);
            if ($pat) {
                $user = $user ?? $pat->tokenable;
                $pat->delete();
            }
        } elseif ($request->user('sanctum')) {
            $token = $request->user('sanctum')->currentAccessToken();
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }
        }

        if ($user) {
            AuditService::log(
                action: 'logout',
                module: 'auth',
                recordType: User::class,
                recordId: $user->id,
            );
        }

        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return ApiResponse::success(null, 'Logged out successfully', 200)
                ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
                ->header('Pragma', 'no-cache')
                ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
        }

        return redirect()
            ->route('login')
            ->with('success', 'You have been logged out successfully.')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT')
            ->header('Clear-Site-Data', '"cache", "storage"');
    }

    /**
     * Return authenticated user profile & permissions
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role.permissions');

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role ? [
                    'id' => $user->role->id,
                    'name' => $user->role->name,
                    'display_name' => $user->role->display_name,
                ] : null,
                'permissions' => $user->role?->permissions->pluck('name')->toArray() ?? [],
            ],
        ], 'Authenticated user fetched successfully', 200);
    }
}

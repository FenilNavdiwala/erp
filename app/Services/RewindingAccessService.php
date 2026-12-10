<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\JobCard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RewindingAccessService
{
    public const DEFAULT_PASSWORD = 'rewinding@123';
    private const PASSWORD_KEY = 'rewinding_tab_password';
    private const VERSION_KEY = 'rewinding_tab_password_version';

    public static function getPasswordHash(): string
    {
        $setting = AppSetting::where('key', self::PASSWORD_KEY)->first();
        if ($setting && !empty($setting->value)) {
            return $setting->value;
        }

        $hash = Hash::make(self::DEFAULT_PASSWORD);
        AppSetting::updateOrCreate(
            ['key' => self::PASSWORD_KEY],
            ['value' => $hash]
        );
        AppSetting::updateOrCreate(
            ['key' => self::VERSION_KEY],
            ['value' => '1']
        );

        return $hash;
    }

    public static function getPasswordVersion(): string
    {
        return (string) (AppSetting::where('key', self::VERSION_KEY)->value('value') ?? '1');
    }

    public static function verifyPassword(string $plainPassword): bool
    {
        return Hash::check($plainPassword, self::getPasswordHash());
    }

    public static function changePassword(string $newPassword, ?int $userId = null): void
    {
        AppSetting::updateOrCreate(
            ['key' => self::PASSWORD_KEY],
            [
                'value' => Hash::make($newPassword),
                'updated_by' => $userId,
            ]
        );

        $nextVersion = (int) self::getPasswordVersion() + 1;
        AppSetting::updateOrCreate(
            ['key' => self::VERSION_KEY],
            [
                'value' => (string) $nextVersion,
                'updated_by' => $userId,
            ]
        );
    }

    public static function canChangePassword(?User $user): bool
    {
        return $user !== null && ($user->isSuperAdmin() || $user->hasRole('admin'));
    }

    public static function unlock(Request $request, JobCard $jobCard): string
    {
        $version = self::getPasswordVersion();
        if ($request->hasSession()) {
            $request->session()->put("rewinding_unlocks.{$jobCard->id}", $version);
        }

        $token = Str::random(40);
        $userId = $request->user()?->id ?? 0;
        Cache::put(
            self::cacheKey($userId, $jobCard->id, $token),
            $version,
            now()->addMinutes(30)
        );

        return $token;
    }

    public static function lock(Request $request, JobCard $jobCard): void
    {
        if ($request->hasSession()) {
            $request->session()->forget("rewinding_unlocks.{$jobCard->id}");
        }

        $token = (string) ($request->header('X-Rewinding-Token') ?: $request->input('rewinding_token', ''));
        if ($token !== '') {
            $userId = $request->user()?->id ?? 0;
            Cache::forget(self::cacheKey($userId, $jobCard->id, $token));
        }
    }

    public static function isUnlocked(Request $request, JobCard $jobCard): bool
    {
        $currentVersion = self::getPasswordVersion();

        if ($request->hasSession()) {
            $sessionVersion = $request->session()->get("rewinding_unlocks.{$jobCard->id}");
            if ($sessionVersion !== null && (string) $sessionVersion === $currentVersion) {
                return true;
            }
        }

        $token = (string) ($request->header('X-Rewinding-Token') ?: $request->input('rewinding_token', ''));
        if ($token !== '') {
            $userId = $request->user()?->id ?? 0;
            $cachedVersion = Cache::get(self::cacheKey($userId, $jobCard->id, $token));
            if ($cachedVersion !== null && (string) $cachedVersion === $currentVersion) {
                return true;
            }
        }

        return false;
    }

    public static function unlockModule(Request $request): string
    {
        $version = self::getPasswordVersion();
        if ($request->hasSession()) {
            $request->session()->put('rewinding_module_unlock', $version);
        }

        $token = Str::random(40);
        $userId = $request->user()?->id ?? 0;
        Cache::put(
            self::moduleCacheKey($userId, $token),
            $version,
            now()->addMinutes(30)
        );

        return $token;
    }

    public static function lockModule(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget('rewinding_module_unlock');
        }

        $token = (string) ($request->header('X-Rewinding-Token') ?: $request->input('rewinding_token', ''));
        if ($token !== '') {
            $userId = $request->user()?->id ?? 0;
            Cache::forget(self::moduleCacheKey($userId, $token));
        }
    }

    public static function isModuleUnlocked(Request $request): bool
    {
        $currentVersion = self::getPasswordVersion();

        if ($request->hasSession()) {
            $sessionVersion = $request->session()->get('rewinding_module_unlock');
            if ($sessionVersion !== null && (string) $sessionVersion === $currentVersion) {
                return true;
            }
        }

        $token = (string) ($request->header('X-Rewinding-Token') ?: $request->input('rewinding_token', ''));
        if ($token !== '') {
            $userId = $request->user()?->id ?? 0;
            $cachedVersion = Cache::get(self::moduleCacheKey($userId, $token));
            if ($cachedVersion !== null && (string) $cachedVersion === $currentVersion) {
                return true;
            }
        }

        return false;
    }

    private static function cacheKey(int $userId, int $jobCardId, string $token): string
    {
        return "rewinding_unlock:{$userId}:{$jobCardId}:" . hash('sha256', $token);
    }

    private static function moduleCacheKey(int $userId, string $token): string
    {
        return "rewinding_module_unlock:{$userId}:" . hash('sha256', $token);
    }
}

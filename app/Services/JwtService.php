<?php

namespace App\Services;

use App\Models\JwtToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class JwtService
{
    /**
     * @return array{token: string, payload_key: string, expires_in: int, jti: string}
     */
    public static function issue(User $user): array
    {
        $ttl = max(1, (int) config('jwt.ttl', 120));
        $now = time();
        $jti = bin2hex(random_bytes(16));
        $payloadKey = base64_encode(random_bytes(32));

        $token = self::encode([
            'iss' => config('app.url'),
            'sub' => $user->id,
            'jti' => $jti,
            'iat' => $now,
            'exp' => $now + ($ttl * 60),
        ]);

        JwtToken::create([
            'user_id' => $user->id,
            'jti' => $jti,
            'key_encrypted' => Crypt::encryptString($payloadKey),
            'expires_at' => now()->addMinutes($ttl),
        ]);

        return [
            'token' => $token,
            'payload_key' => $payloadKey,
            'expires_in' => $ttl * 60,
            'jti' => $jti,
        ];
    }

    public static function authenticate(?string $token): ?User
    {
        $payload = self::payload($token);
        if (!$payload) {
            return null;
        }

        $record = self::activeRecord($payload['jti']);
        if (!$record) {
            return null;
        }

        $user = User::with('role.permissions')->find($payload['sub']);

        if (!$user || !$user->is_active) {
            return null;
        }

        return $user;
    }

    public static function payloadKeyFromRequest(Request $request): ?string
    {
        if ($request->hasSession()) {
            $sessionKey = $request->session()->get('payload_key');
            if (PayloadCipher::validKey(is_string($sessionKey) ? $sessionKey : null)) {
                return $sessionKey;
            }
        }

        return self::payloadKeyForToken($request->bearerToken());
    }

    public static function payloadKeyForToken(?string $token): ?string
    {
        $payload = self::payload($token);
        if (!$payload) {
            return null;
        }

        $record = self::activeRecord($payload['jti']);
        if (!$record) {
            return null;
        }

        try {
            $key = Crypt::decryptString($record->key_encrypted);
        } catch (\Throwable) {
            return null;
        }

        return PayloadCipher::validKey($key) ? $key : null;
    }

    public static function revoke(?string $jti): void
    {
        if (!$jti) {
            return;
        }

        JwtToken::where('jti', $jti)->whereNull('revoked_at')->update([
            'revoked_at' => now(),
        ]);
    }

    public static function revokeBearer(?string $token): void
    {
        $payload = self::payload($token, true);
        if ($payload) {
            self::revoke($payload['jti']);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function payload(?string $token, bool $allowExpired = false): ?array
    {
        if (!is_string($token) || substr_count($token, '.') !== 2) {
            return null;
        }

        [$header64, $payload64, $signature64] = explode('.', $token);
        $header = json_decode(self::base64UrlDecode($header64), true);
        $payload = json_decode(self::base64UrlDecode($payload64), true);
        $signature = self::base64UrlDecode($signature64);

        if (!is_array($header) || ($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            return null;
        }

        if (!is_string($signature) || !hash_equals(self::sign($header64.'.'.$payload64), $signature)) {
            return null;
        }

        if (!is_array($payload) || !isset($payload['sub'], $payload['jti'], $payload['exp'])) {
            return null;
        }

        if (!$allowExpired && (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function encode(array $payload): string
    {
        $header = self::base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256',
        ], JSON_THROW_ON_ERROR));
        $body = self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));

        return $header.'.'.$body.'.'.self::base64UrlEncode(self::sign($header.'.'.$body));
    }

    private static function sign(string $data): string
    {
        return hash_hmac('sha256', $data, self::secret(), true);
    }

    private static function secret(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded === false || $decoded === '') {
                throw new RuntimeException('APP_KEY is not valid base64.');
            }

            return $decoded;
        }

        if ($key === '') {
            throw new RuntimeException('APP_KEY is missing.');
        }

        return $key;
    }

    private static function activeRecord(string $jti): ?JwtToken
    {
        return JwtToken::query()
            ->where('jti', $jti)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}

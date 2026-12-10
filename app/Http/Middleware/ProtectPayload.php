<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use App\Services\PayloadCipher;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ProtectPayload
{
    /**
     * Decrypt an AES-GCM request body and encrypt JSON responses for callers
     * that send X-Payload-Encryption: 1.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('login') || $request->is('api/auth/login')) {
            return $next($request);
        }

        $key = JwtService::payloadKeyFromRequest($request);

        if ($this->bodyIsEncrypted($request)) {
            if (!$key) {
                return response()->json(['message' => 'Encrypted payload cannot be read.'], 400);
            }

            try {
                $decoded = json_decode(PayloadCipher::decrypt($request->json()->all(), $key), true);
            } catch (RuntimeException) {
                return response()->json(['message' => 'Unable to read encrypted payload.'], 400);
            }

            if (!is_array($decoded)) {
                return response()->json(['message' => 'Encrypted payload must be a JSON object.'], 400);
            }

            // ConvertEmptyStringsToNull already ran on the ciphertext, so blank
            // strings inside the decrypted body must be normalized here.
            $request->json()->replace($this->normalize($decoded));
        }

        $response = $next($request);

        if ($key && $request->headers->get('X-Payload-Encryption') === '1') {
            return $this->encrypt($response, $key);
        }

        return $response;
    }

    private function normalize(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            foreach ($value as $childKey => $child) {
                $value[$childKey] = $this->normalize($child, is_string($childKey) ? $childKey : null);
            }

            return $value;
        }

        if (!is_string($value)) {
            return $value;
        }

        $skipTrim = in_array($key, ['password', 'password_confirmation', 'current_password'], true);
        $value = $skipTrim ? $value : trim($value);

        return $value === '' ? null : $value;
    }

    private function bodyIsEncrypted(Request $request): bool
    {
        if (!$request->isJson()) {
            return false;
        }

        $data = $request->json()->all();

        return ($data['encrypted'] ?? false) === true;
    }

    private function encrypt(Response $response, string $key): Response
    {
        if (!$response instanceof JsonResponse) {
            return $response;
        }

        $response->setData(PayloadCipher::encrypt($response->getContent(), $key));
        $response->headers->set('X-Payload-Encrypted', '1');

        return $response;
    }
}

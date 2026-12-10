<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StandardizeApiResponse
{
    /**
     * Standardize all /api/* JSON responses into:
     * {
     *   "status": true|false,
     *   "message": "...",
     *   "data": ...
     * }
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->is('api/*') || !($response instanceof JsonResponse)) {
            return $response;
        }

        $payload = $response->getData(true);

        if (is_array($payload) && ($payload['encrypted'] ?? false) === true) {
            return $response;
        }

        if (is_array($payload) && array_key_exists('status', $payload) && is_bool($payload['status']) && array_key_exists('data', $payload)) {
            return $response;
        }

        $ok = $response->isSuccessful();
        $message = $ok ? 'Success' : 'Request failed.';
        $data = $payload;

        if (is_array($payload) && isset($payload['message']) && is_string($payload['message'])) {
            $message = $payload['message'];
            $rest = $payload;
            unset($rest['message']);
            $data = $rest === [] ? null : $rest;
        }

        $response->setData([
            'status' => $ok,
            'message' => $message,
            'data' => $data,
        ]);

        return $response;
    }
}

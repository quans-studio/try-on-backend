<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidateApiClientKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('api_client.key', '');

        if ($expected === '') {
            abort(503, 'API client key is not configured.');
        }

        $provided = $this->extractKey($request);

        if (! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        return $next($request);
    }

    private function extractKey(Request $request): string
    {
        $header = $request->header('X-Api-Key', '');
        if ($header !== '') {
            return $header;
        }

        $authorization = $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }
}

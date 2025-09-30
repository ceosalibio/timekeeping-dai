<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Accept API key in header: x-api-key or Authorization: Bearer
        $key = $request->header('x-api-key') ?? null;
        if (!$key && $request->bearerToken()) {
            $key = $request->bearerToken();
        }

        if ($key !== config('app.api_key')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
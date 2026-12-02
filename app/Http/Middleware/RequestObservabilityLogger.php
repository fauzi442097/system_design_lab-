<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestObservabilityLogger
{
    /**
     * Log basic request metadata without exposing sensitive data.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        Log::info('HTTP Request', [
            'timestamp' => now()->toIso8601String(),
            'server' => config('app.server_id'),
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}

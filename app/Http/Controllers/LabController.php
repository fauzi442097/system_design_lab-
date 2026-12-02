<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use Throwable;

class LabController extends Controller
{
    /**
     * Render the authenticated System Design Lab dashboard.
     */
    public function dashboard(Request $request): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'serverId' => config('app.server_id'),
            'authenticated' => Auth::check(),
            'userName' => $user?->name,
            'userEmail' => $user?->email,
            'maskedSessionId' => $this->maskToken($request->session()->getId()),
            'maskedCsrfToken' => $this->maskToken($request->session()->token()),
            'sessionDriver' => config('session.driver'),
        ]);
    }

    /**
     * Return server, authentication, and masked session details.
     */
    public function debug(Request $request): JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'server' => config('app.server_id'),
            'authenticated' => Auth::check(),
            'user' => $user?->email,
            'session_id' => $this->maskToken($request->session()->getId()),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Lightweight application health endpoint.
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'server' => config('app.server_id'),
        ]);
    }

    /**
     * Check dependency connectivity without exposing credentials.
     */
    public function services(): JsonResponse
    {
        $postgresStatus = 'ok';
        $redisStatus = 'ok';

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (Throwable) {
            $postgresStatus = 'error';
        }

        try {
            $connectionName = config('session.connection') ?: 'default';
            Redis::connection($connectionName)->ping();
        } catch (Throwable) {
            $redisStatus = 'error';
        }

        $overallOk = $postgresStatus === 'ok' && $redisStatus === 'ok';

        return response()->json([
            'server' => config('app.server_id'),
            'services' => [
                'postgres' => $postgresStatus,
                'redis' => $redisStatus,
            ],
        ], $overallOk ? 200 : 503);
    }

    /**
     * Mask a session/token string so the full secret is never exposed.
     */
    private function maskToken(?string $token): ?string
    {
        if (! $token) {
            return null;
        }

        $length = strlen($token);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($token, 0, 4).str_repeat('*', $length - 8).substr($token, -4);
    }
}

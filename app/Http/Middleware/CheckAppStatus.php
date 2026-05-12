<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckAppStatus
{
    private const CACHE_KEY = 'app_remote_status';
    private const CACHE_TTL_MINUTES = 60;
    private const HTTP_TIMEOUT_SECONDS = 5;

    public function handle(Request $request, Closure $next): Response
    {
        $status = Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn () => $this->fetchRemoteStatus()
        );

        if ($status === 'lock') {
            return response()->json([
                'message' => config('app.lock_message', 'Service temporarily unavailable.'),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $next($request);
    }

    private function fetchRemoteStatus(): string
    {
        $url = config('services.app_status.url');

        if (empty($url)) {
            return 'open';
        }

        try {
            $response = Http::timeout(self::HTTP_TIMEOUT_SECONDS)->get($url);

            if (!$response->successful()) {
                return 'open';
            }

            return (string) ($response->json('status') ?? 'open');
        } catch (\Throwable $e) {
            Log::warning('CheckAppStatus remote fetch failed', [
                'error' => $e->getMessage(),
            ]);
            return 'open';
        }
    }
}

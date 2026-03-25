<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QrRateLimit
{
    public function handle(Request $request, Closure $next): mixed
    {
        $token   = $request->input('token') ?? $request->route('token');
        $seconds = (int) env('QR_SCAN_RATE_LIMIT', 30);

        if (!$token) {
            return $next($request);
        }

        $cacheKey = "qr_scan:{$token}";

        if (Cache::has($cacheKey)) {
            $remaining = Cache::get($cacheKey . '_ttl', $seconds);
            return response()->json([
                'message' => "Escaneo muy rápido. Espere {$seconds} segundos entre escaneos.",
                'retry_after' => $seconds,
            ], 429);
        }

        Cache::put($cacheKey, true, $seconds);
        Cache::put($cacheKey . '_ttl', $seconds, $seconds);

        return $next($request);
    }
}
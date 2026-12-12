<?php

namespace App\Http\Middleware;

use App\Models\ApiUsageLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiUsageLoggerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        try {
            $path = '/'.ltrim($request->path(), '/');
            // Lewati polling idle alert-signal agar log tetap informatif
            if (in_array($path, ['/api/alert-signal', '/api/alert_signal.php'], true) && $request->isMethod('GET')) {
                $content = (string) $response->getContent();
                if (! str_contains($content, '"active":true')) {
                    return $response;
                }
            }

            $ua = (string) ($request->userAgent() ?? '');
            $source = match (true) {
                str_contains(strtolower($ua), 'dalvik') || str_contains(strtolower($ua), 'okhttp') || str_contains(strtolower($ua), 'android') => 'android_apk',
                str_contains(strtolower($ua), 'curl') || str_contains(strtolower($ua), 'powershell') || str_contains(strtolower($ua), 'postman') => 'api_client',
                default => 'web_browser',
            };

            ApiUsageLog::create([
                'method' => strtoupper($request->method()),
                'endpoint' => mb_substr($path, 0, 180),
                'query_string' => mb_substr((string) ($request->getQueryString() ?? ''), 0, 255) ?: null,
                'status_code' => $response->getStatusCode(),
                'duration_ms' => max(1, (int) round((microtime(true) - $start) * 1000)),
                'ip_address' => $request->ip(),
                'source_type' => $source,
                'user_agent' => mb_substr($ua, 0, 255) ?: null,
            ]);
        } catch (Throwable) {
            // Jangan gagalkan respons API bila tabel log belum dimigrasi
        }

        return $response;
    }
}

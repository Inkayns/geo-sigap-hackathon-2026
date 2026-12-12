<?php

declare(strict_types=1);

use App\Models\ApiCache;

if (! function_exists('is_indonesia_coord')) {
    function is_indonesia_coord(float $lat, float $lng): bool
    {
        return $lat >= -11.5 && $lat <= 6.5 && $lng >= 94.5 && $lng <= 141.5;
    }
}

if (! function_exists('haversine_km')) {
    function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}

if (! function_exists('bearing_deg')) {
    function bearing_deg(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dLambda = deg2rad($lng2 - $lng1);
        $y = sin($dLambda) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLambda);

        return fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);
    }
}

if (! function_exists('destination_point')) {
    function destination_point(float $lat, float $lng, float $bearingDeg, float $distanceKm): array
    {
        $r = 6371.0;
        $delta = $distanceKm / $r;
        $theta = deg2rad($bearingDeg);
        $phi1 = deg2rad($lat);
        $lambda1 = deg2rad($lng);

        $phi2 = asin(sin($phi1) * cos($delta) + cos($phi1) * sin($delta) * cos($theta));
        $lambda2 = $lambda1 + atan2(
            sin($theta) * sin($delta) * cos($phi1),
            cos($delta) - sin($phi1) * sin($phi2)
        );

        return [
            'lat' => round(rad2deg($phi2), 6),
            'lng' => round(rad2deg($lambda2), 6),
        ];
    }
}

if (! function_exists('normalize_id_phone')) {
    function normalize_id_phone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', trim($raw));
        if ($digits === '' || strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }
        if (! str_starts_with($digits, '62')) {
            return null;
        }

        return $digits;
    }
}

if (! function_exists('cache_get')) {
    function cache_get(string $key, int $ttlSeconds): ?array
    {
        try {
            $row = ApiCache::find($key);
            if ($row && (time() - strtotime((string) $row->fetched_at)) <= $ttlSeconds) {
                $decoded = json_decode((string) $row->payload, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (Throwable) {
            // Fallback ke file cache sementara
        }

        $file = storage_path('framework/cache/geosigap_'.md5($key).'.json');
        if (is_file($file) && (time() - filemtime($file)) <= $ttlSeconds) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}

if (! function_exists('cache_set')) {
    function cache_set(string $key, array $data): void
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }
        try {
            ApiCache::updateOrCreate(
                ['cache_key' => $key],
                ['payload' => $json, 'fetched_at' => date('Y-m-d H:i:s')]
            );

            return;
        } catch (Throwable) {
            // Fallback ke file cache
        }
        $file = storage_path('framework/cache/geosigap_'.md5($key).'.json');
        @file_put_contents($file, $json);
    }
}

if (! function_exists('cache_get_stale')) {
    function cache_get_stale(string $key): ?array
    {
        return cache_get($key, 86400 * 30);
    }
}

if (! function_exists('http_request_json')) {
    function http_request_json(
        string $url,
        string $method = 'GET',
        array $headers = [],
        $body = null,
        int $timeout = 8
    ): array {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'error' => 'Ekstensi cURL PHP tidak aktif', 'data' => null, 'headers' => []];
        }
        $respHeaders = [];
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'User-Agent: GEONOVA-GEOSIGAP-Laravel/2.0'], $headers),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HEADERFUNCTION => function ($ch, $headerLine) use (&$respHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return $len;
            },
        ];
        if (strtoupper($method) === 'POST') {
            $opts[CURLOPT_POST] = true;
            if ($body !== null) {
                $opts[CURLOPT_POSTFIELDS] = is_array($body) ? json_encode($body) : (string) $body;
            }
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'status' => $status, 'error' => $err ?: 'Permintaan HTTP gagal', 'data' => null, 'headers' => $respHeaders];
        }
        $decoded = json_decode((string) $raw, true);

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'error' => $status >= 200 && $status < 300 ? '' : ('HTTP '.$status),
            'data' => is_array($decoded) ? $decoded : null,
            'raw' => (string) $raw,
            'headers' => $respHeaders,
        ];
    }
}

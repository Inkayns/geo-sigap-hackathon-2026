<?php

namespace App\Services;

class AlertSignalService
{
    public function filePath(): string
    {
        $dir = storage_path('app/geosigap');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir.'/live_signal.json';
    }

    public function emit(int $level, string $volcanoName, float $lat, float $lng, string $eventTitle, int $ttlSeconds = 120): string
    {
        $nowTs = time();
        $slugVol = trim((string) preg_replace('/[^a-z0-9]+/i', '_', strtolower($volcanoName)), '_');
        $signalId = 'sig_'.$nowTs.'_lv'.$level.'_'.$slugVol;

        $payload = [
            'signal_id' => $signalId,
            'level' => $level,
            'volcano_name' => $volcanoName,
            'volcano_lat' => $lat,
            'volcano_lng' => $lng,
            'event_title' => $eventTitle,
            'created_ts' => $nowTs,
            'expires_ts' => $nowTs + $ttlSeconds,
        ];

        @file_put_contents($this->filePath(), json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $signalId;
    }

    public function current(): array
    {
        $path = $this->filePath();
        if (! is_file($path)) {
            return ['ok' => true, 'active' => false, 'signal' => null];
        }

        $raw = @file_get_contents($path);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($data) || empty($data['signal_id'])) {
            return ['ok' => true, 'active' => false, 'signal' => null];
        }

        $now = time();
        $expires = (int) ($data['expires_ts'] ?? 0);
        if ($expires > 0 && $now > $expires) {
            @unlink($path);

            return ['ok' => true, 'active' => false, 'signal' => null];
        }

        return [
            'ok' => true,
            'active' => true,
            'signal' => $data,
            'remaining_sec' => max(0, $expires - $now),
        ];
    }

    public function clear(): array
    {
        $path = $this->filePath();
        if (is_file($path)) {
            @unlink($path);
        }

        return ['ok' => true, 'active' => false, 'signal' => null];
    }
}

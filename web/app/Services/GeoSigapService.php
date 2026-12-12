<?php

namespace App\Services;

use mysqli;
use Throwable;

class GeoSigapService
{
    private static bool $booted = false;

    public function boot(): void
    {
        if (self::$booted) {
            return;
        }

        date_default_timezone_set((string) config('app.timezone', 'Asia/Jakarta'));

        // Jembatani konfigurasi Laravel ke modul domain engine (0 secret di kode sumber)
        $GLOBALS['config'] = [
            'app' => [
                'site_url' => (string) config('geosigap.site_url', url('/')),
                'timezone' => (string) config('app.timezone', 'Asia/Jakarta'),
                'demo_mode' => (bool) config('geosigap.demo_mode', false),
                'cache_ttl_seconds' => (int) config('geosigap.cache_ttl_seconds', 180),
            ],
            'magma' => config('geosigap.magma', []),
            'whatsapp' => config('geosigap.whatsapp', []),
            'email' => config('geosigap.email', []),
        ];

        $GLOBALS['db'] = $this->openMysqli();

        $base = app_path('Services/Engine');
        require_once $base.'/laravel_helpers.php';
        require_once $base.'/secret_vault.php';
        require_once $base.'/pvmbg_levels.php';
        require_once $base.'/magma_mapper.php';
        require_once $base.'/magma_client.php';
        require_once $base.'/hazard_engine.php';
        require_once $base.'/population_data.php';
        require_once $base.'/wa_formatter.php';
        require_once $base.'/whatsapp_gateway.php';
        require_once $base.'/email_gateway.php';

        self::$booted = true;
    }

    public function mysqli(): ?mysqli
    {
        $this->boot();

        return $GLOBALS['db'] instanceof mysqli ? $GLOBALS['db'] : null;
    }

    private function openMysqli(): ?mysqli
    {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conn = new mysqli(
                (string) config('database.connections.mysql.host', '127.0.0.1'),
                (string) config('database.connections.mysql.username', 'root'),
                (string) config('database.connections.mysql.password', ''),
                (string) config('database.connections.mysql.database', 'geo_sigap'),
                (int) config('database.connections.mysql.port', 3306)
            );
            $conn->set_charset('utf8mb4');

            return $conn;
        } catch (Throwable) {
            return null;
        }
    }
}

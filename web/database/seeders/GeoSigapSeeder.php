<?php

namespace Database\Seeders;

use App\Services\GeoSigapService;
use Illuminate\Database\Seeder;

class GeoSigapSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(GeoSigapService::class);
        $db = $service->mysqli();
        if ($db) {
            ensure_population_zones_table($db);
            ensure_citizens_registry_table($db);
        }
    }
}

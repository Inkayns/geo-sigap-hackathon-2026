<?php

namespace Database\Seeders;

use App\Models\User;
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

        $defaultAdmins = [
            [
                'name' => 'Erick Yusiandra',
                'email' => 'admin@geosigap.web.id',
                'password' => 'Geosigap2026!',
                'role' => 'super_admin',
                'phone' => '08159816230',
                'is_active' => true,
            ],
            [
                'name' => 'Operator BPBD Posko',
                'email' => 'bpbd@geosigap.web.id',
                'password' => 'BpbdSiaga2026!',
                'role' => 'operator_bpbd',
                'phone' => '081227001001',
                'is_active' => true,
            ],
            [
                'name' => 'Ruki Rizal Nul Fikri (Tim SAR)',
                'email' => 'sar@geosigap.web.id',
                'password' => 'SarSiaga2026!',
                'role' => 'tim_sar',
                'phone' => '081231004001',
                'is_active' => true,
            ],
        ];

        foreach ($defaultAdmins as $u) {
            User::firstOrCreate(
                ['email' => $u['email']],
                $u
            );
        }
    }
}

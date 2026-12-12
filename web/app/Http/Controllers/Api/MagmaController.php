<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MagmaController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function data(Request $request): JsonResponse
    {
        $this->geoSigap->boot();
        $key = (string) $request->query('type', 'all');

        if ($key === 'my_location') {
            $lat = (float) $request->query('lat', -5.4292);
            $lng = (float) $request->query('lng', 105.2610);

            return response()->json(magma_get_my_location($lat, $lng));
        }

        $allowed = ['all', 'volcano', 'earthquake', 'tsunami', 'ground_movement'];
        if (! in_array($key, $allowed, true)) {
            return response()->json(['ok' => false, 'error' => 'Jenis data tidak valid.'], 400);
        }

        if ($key === 'all') {
            $data = magma_get_all();
            foreach ($data['hazards']['earthquake'] as &$eq) {
                $eq['zones'] = build_quake_zones($eq);
            }
            unset($eq);
            foreach ($data['hazards']['volcano'] as &$v) {
                $v['ash_plume'] = build_ash_plume_polygon($v);
            }
            unset($v);
            $data['tectonics'] = magma_tectonic_plates_and_faults();
            $data['magma_modules'] = [
                ['code' => 'ROQ', 'name' => 'Response on Earthquake & Lempeng/Sesar', 'desc' => 'Parameter gempa, mekanisme sumber, sesar pemicu, dan tanggapan dampak geologi.'],
                ['code' => 'VAR', 'name' => 'Volcanic Activity Report', 'desc' => 'Laporan visual kawah, cuaca, tingkat aktivitas Level I–IV, dan rekomendasi KRB PVMBG.'],
                ['code' => 'VONA', 'name' => 'Volcano Observatory Notice for Aviation', 'desc' => 'Kode warna penerbangan, tinggi kolom abu, dan arah sebaran abu vulkanik.'],
                ['code' => 'GT', 'name' => 'Gerakan Tanah (Landslide)', 'desc' => 'Zona prakiraan potensi longsor berbasis curah hujan/topografi dan tanggapan kejadian.'],
                ['code' => 'SEIS/CCTV', 'name' => 'Live Seismogram & Visual Kawah', 'desc' => 'Wadah pemantauan sinyal kegempaan vulkanik & visual kawah gunung api.'],
                ['code' => 'CAP/KRB', 'name' => 'Common Alerting Protocol & KRB', 'desc' => 'Standar peringatan dini terstruktur berbasis lokasi terhadap Kawasan Rawan Bencana.'],
            ];
            $data['ok'] = true;

            return response()->json($data);
        }

        $res = magma_get($key);
        if ($key === 'earthquake') {
            foreach ($res['items'] as &$eq) {
                $eq['zones'] = build_quake_zones($eq);
            }
            unset($eq);
        } elseif ($key === 'volcano') {
            foreach ($res['items'] as &$v) {
                $v['ash_plume'] = build_ash_plume_polygon($v);
            }
            unset($v);
        }
        $res['ok'] = true;

        return response()->json($res);
    }

    public function hub(Request $request): JsonResponse
    {
        $this->geoSigap->boot();
        $lat = (float) $request->query('lat', -5.4292);
        $lng = (float) $request->query('lng', 105.2610);
        $forceRefresh = $request->boolean('refresh');

        $cacheKey = 'magma_enduser_hub_v3';
        $hub = $forceRefresh ? null : cache_get($cacheKey, 180);

        $liveOrSnapshot = static function (string $path, array $snapshotItems): array {
            $res = magma_authed_get($path, 5);
            if ($res['ok'] && is_array($res['data'])) {
                $rows = $res['data']['data'] ?? ($res['data']['latest'] ?? $res['data']);
                if (is_array($rows) && count($rows) > 0) {
                    return [
                        'live' => true,
                        'endpoint' => $path,
                        'count' => count($rows),
                        'items' => array_slice(array_is_list($rows) ? $rows : [$rows], 0, 70),
                    ];
                }
            }

            return [
                'live' => false,
                'endpoint' => $path,
                'count' => count($snapshotItems),
                'items' => $snapshotItems,
            ];
        };

        if ($hub === null) {
            $snap = magma_load_official_snapshot();
            $modules = [
                'var' => $liveOrSnapshot('/api/v2/volcano/var', $snap['var'] ?? []),
                'ven' => $liveOrSnapshot('/api/v2/volcano/ven?page=1', $snap['ven'] ?? []),
                'vona' => $liveOrSnapshot('/api/v2/volcano/vona', $snap['vona'] ?? []),
                'earthquake' => $liveOrSnapshot('/api/v2/earthquake-tsunami', $snap['earthquakes'] ?? []),
                'ground_movement' => $liveOrSnapshot('/api/v2/ground-movement', $snap['ground_movements'] ?? []),
                'press_release' => $liveOrSnapshot('/api/v2/press-release?page=1&limit=10', $snap['press_releases'] ?? []),
            ];
            $liveCount = count(array_filter($modules, static fn ($m) => ! empty($m['live'])));

            $hub = [
                'ok' => true,
                'base_url' => magma_base_url(),
                'live_modules_count' => $liveCount,
                'total_modules_count' => count($modules),
                'connection_status' => $liveCount > 0 ? 'LIVE_MAGMA_API_V2' : 'CACHED_OFFICIAL_PVMBG',
                'connection_note' => $liveCount > 0
                    ? 'Data diperbarui langsung dari server resmi MAGMA Indonesia (PVMBG).'
                    : 'Menampilkan arsip data resmi terbaru MAGMA PVMBG (69 gunung api, VAR, VEN, VONA, gempa & gerakan tanah).',
                'fetched_at' => date('d M Y, H:i').' WIB',
                'modules' => $modules,
            ];
            cache_set($cacheKey, $hub);
        }

        $hub['my_location'] = magma_get_my_location($lat, $lng);

        return response()->json($hub);
    }

    public function evacuation(Request $request): JsonResponse
    {
        $this->geoSigap->boot();
        $input = $request->all();

        $userLat = isset($input['user_lat']) ? (float) $input['user_lat'] : -5.4292;
        $userLng = isset($input['user_lng']) ? (float) $input['user_lng'] : 105.2610;
        if (! is_indonesia_coord($userLat, $userLng)) {
            return response()->json(['ok' => false, 'message' => 'Koordinat lokasi pengguna harus berada dalam wilayah Indonesia.'], 422);
        }

        $condition = (string) ($input['condition'] ?? 'dalam_gedung');
        if (! in_array($condition, ['dalam_gedung', 'pesisir', 'lereng_gunung', 'ruang_terbuka'], true)) {
            $condition = 'dalam_gedung';
        }
        $travelMode = in_array((string) ($input['travel_mode'] ?? 'foot'), ['foot', 'driving'], true)
            ? (string) $input['travel_mode']
            : 'foot';

        $eqLat = isset($input['eq_lat']) && $input['eq_lat'] !== '' ? (float) $input['eq_lat'] : null;
        $eqLng = isset($input['eq_lng']) && $input['eq_lng'] !== '' ? (float) $input['eq_lng'] : null;

        if ($eqLat !== null && $eqLng !== null && is_indonesia_coord($eqLat, $eqLng)) {
            $quake = [
                'id' => (string) ($input['eq_id'] ?? 'custom_sim_'.time()),
                'name' => trim((string) ($input['eq_place'] ?? 'Simulasi Episenter Kustom')),
                'lat' => $eqLat,
                'lng' => $eqLng,
                'mag' => max(2.0, min(9.5, (float) ($input['eq_mag'] ?? 6.2))),
                'depth_km' => max(5.0, min(600.0, (float) ($input['eq_depth'] ?? 15.0))),
                'tsunami_potential' => filter_var($input['eq_tsunami'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        } else {
            $eqData = magma_get('earthquake');
            $items = $eqData['items'] ?? [];
            if (count($items) === 0) {
                return response()->json(['ok' => false, 'message' => 'Data gempa belum tersedia.'], 404);
            }
            usort($items, static fn ($a, $b) => haversine_km($userLat, $userLng, (float) $a['lat'], (float) $a['lng'])
                <=> haversine_km($userLat, $userLng, (float) $b['lat'], (float) $b['lng']));
            $quake = $items[0];
        }

        return response()->json(plan_multi_factor_evacuation($userLat, $userLng, $quake, $condition, $travelMode));
    }

    public function populationZones(Request $request): JsonResponse
    {
        $db = $this->geoSigap->mysqli();
        $category = trim((string) $request->query('category', 'all'));
        $volcano = trim((string) $request->query('volcano', ''));

        $zones = $volcano !== ''
            ? find_population_zones_for_volcano($db, $volcano)
            : get_all_population_zones($db);

        if ($category !== 'all' && $category !== '') {
            $zones = array_values(array_filter($zones, static fn ($z) => ($z['zone_category'] ?? '') === $category));
        }

        $totalPenduduk = array_sum(array_map(static fn ($z) => (int) $z['total_penduduk'], $zones));
        $totalRentan = array_sum(array_map(static fn ($z) => (int) $z['kelompok_rentan'], $zones));

        return response()->json([
            'ok' => true,
            'storage' => $db ? 'mysql' : 'fallback',
            'table' => 'population_zones',
            'summary' => [
                'total_zones' => count($zones),
                'dekat_gunung_count' => count(array_filter($zones, static fn ($z) => $z['zone_category'] === 'dekat_gunung')),
                'jauh_aman_count' => count(array_filter($zones, static fn ($z) => $z['zone_category'] === 'jauh_aman')),
                'total_penduduk' => $totalPenduduk,
                'total_kelompok_rentan' => $totalRentan,
            ],
            'zones' => $zones,
        ]);
    }
}

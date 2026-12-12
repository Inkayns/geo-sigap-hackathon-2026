<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SarBeacon;
use App\Models\VictimConfirmation;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfirmationController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function index(): JsonResponse
    {
        $this->geoSigap->boot();
        $rows = VictimConfirmation::orderByDesc('id')->limit(50)->get()->map(static function (VictimConfirmation $r): array {
            $arr = $r->toArray();
            $arr['gmaps_url'] = sprintf('https://www.google.com/maps/search/?api=1&query=%.6f,%.6f', (float) $r->latitude, (float) $r->longitude);

            return $arr;
        })->all();

        $summary = [
            'selamat' => 0,
            'butuh_bantuan' => 0,
            'korban_jiwa' => 0,
            'total_injured' => 0,
            'total_casualties' => 0,
            'total_reports' => count($rows),
        ];
        foreach ($rows as $r) {
            $st = $r['condition_status'] ?? 'selamat';
            if (isset($summary[$st])) {
                $summary[$st]++;
            }
            $summary['total_injured'] += (int) ($r['injured_count'] ?? 0);
            $summary['total_casualties'] += (int) ($r['casualty_count'] ?? 0);
        }

        return response()->json([
            'ok' => true,
            'storage' => 'mysql',
            'summary' => $summary,
            'confirmations' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->geoSigap->boot();

        $name = trim((string) $request->input('reporter_name', 'Pengguna GEO-SIGAP')) ?: 'Pengguna GEO-SIGAP';
        $status = strtolower(trim((string) $request->input('condition_status', 'selamat')));
        if (! in_array($status, ['selamat', 'butuh_bantuan', 'korban_jiwa'], true)) {
            $status = 'selamat';
        }
        $injured = max(0, (int) $request->input('injured_count', 0));
        $casualty = max(0, (int) $request->input('casualty_count', 0));
        if ($status === 'korban_jiwa' && $casualty === 0 && $injured === 0) {
            $casualty = 1;
        }
        $lat = (float) ($request->input('lat') ?? $request->input('latitude', -5.4292));
        $lng = (float) ($request->input('lng') ?? $request->input('longitude', 105.2610));
        $locLabel = trim((string) $request->input('location_label', sprintf('%.5f, %.5f', $lat, $lng)));
        $beaconUid = trim((string) $request->input('beacon_uid', ''));
        if ($beaconUid === '') {
            $beaconUid = 'CONF-'.date('YmdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $record = VictimConfirmation::create([
            'beacon_uid' => $beaconUid,
            'reporter_name' => $name,
            'phone' => trim((string) $request->input('phone', '')),
            'email' => trim((string) $request->input('email', '')),
            'condition_status' => $status,
            'injured_count' => $injured,
            'casualty_count' => $casualty,
            'latitude' => $lat,
            'longitude' => $lng,
            'location_label' => $locLabel,
            'notes' => trim((string) $request->input('notes', '')),
            'event_level' => max(1, min(4, (int) $request->input('event_level', 3))),
            'event_title' => trim((string) $request->input('event_title', 'Kejadian Bencana Geologi')),
            'source_platform' => trim((string) $request->input('source_platform', 'web_client')),
        ]);

        if ($status === 'selamat' && $beaconUid !== '') {
            SarBeacon::where('beacon_uid', $beaconUid)->update([
                'status' => 'safe_dismissed',
                'dismissed_at' => date('Y-m-d H:i:s'),
                'last_heartbeat_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return response()->json([
            'ok' => true,
            'id' => (int) $record->id,
            'storage' => 'mysql',
            'condition_status' => $status,
            'message' => $status === 'selamat'
                ? 'Konfirmasi SELAMAT berhasil dicatat di MySQL.'
                : 'Laporan kebutuhan bantuan tercatat di MySQL dan diteruskan ke panel SAR.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SarBeacon;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SarBeaconController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function index(Request $request): Response
    {
        $this->geoSigap->boot();

        // Auto-escalate perangkat yang hilang sinyal > 15 menit tanpa konfirmasi aman
        SarBeacon::where('status', 'monitoring')
            ->where('schedule_mode', 'standard_13m')
            ->whereRaw('TIMESTAMPDIFF(SECOND, last_heartbeat_at, NOW()) >= 900')
            ->update([
                'status' => 'unresponsive_sar',
                'alarm_phase' => 4,
                'escalated_at' => now()->format('Y-m-d H:i:s'),
                'notes' => 'Sinyal perangkat terputus >15 menit tanpa konfirmasi aman. Lokasi terakhir dikunci untuk Tim SAR.',
            ]);

        $rawRows = SarBeacon::orderByRaw("CASE status WHEN 'unresponsive_sar' THEN 1 WHEN 'monitoring' THEN 2 WHEN 'rescued' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('triggered_at')
            ->limit(60)
            ->get();

        $rows = $rawRows->map(static function (SarBeacon $r): array {
            $lat = (float) $r->last_lat;
            $lng = (float) $r->last_lng;

            return [
                'id' => (int) $r->id,
                'beacon_uid' => (string) $r->beacon_uid,
                'source_platform' => (string) $r->source_platform,
                'user_label' => (string) $r->user_label,
                'device_info' => (string) ($r->device_info ?? ''),
                'event_id' => (string) ($r->event_id ?? ''),
                'event_title' => (string) $r->event_title,
                'hazard_type' => (string) $r->hazard_type,
                'last_lat' => $lat,
                'last_lng' => $lng,
                'location_label' => (string) ($r->location_label ?: sprintf('%.5f, %.5f', $lat, $lng)),
                'accuracy_m' => $r->accuracy_m,
                'battery_pct' => $r->battery_pct,
                'schedule_mode' => (string) $r->schedule_mode,
                'alarm_phase' => (int) $r->alarm_phase,
                'status' => (string) $r->status,
                'notes' => (string) ($r->notes ?? ''),
                'triggered_at' => (string) $r->triggered_at,
                'last_heartbeat_at' => (string) $r->last_heartbeat_at,
                'escalated_at' => $r->escalated_at,
                'dismissed_at' => $r->dismissed_at,
                'gmaps_url' => sprintf('https://www.google.com/maps/search/?api=1&query=%.6f,%.6f', $lat, $lng),
            ];
        })->all();

        $format = strtolower((string) ($request->query('format') ?? $request->query('export') ?? 'json'));

        if ($format === 'csv') {
            $lines = [];
            $fh = fopen('php://temp', 'r+');
            fputcsv($fh, ['Beacon UID', 'Status SAR', 'Fase Alarm', 'Nama/Perangkat', 'Platform', 'Kejadian', 'Latitude', 'Longitude', 'Lokasi', 'Baterai (%)', 'Waktu Pemicu', 'Heartbeat Terakhir', 'Eskalasi SAR', 'Catatan', 'Google Maps']);
            foreach ($rows as $row) {
                fputcsv($fh, [
                    $row['beacon_uid'], $row['status'], $row['alarm_phase'], $row['user_label'],
                    $row['source_platform'], $row['event_title'], $row['last_lat'], $row['last_lng'],
                    $row['location_label'], $row['battery_pct'] ?? '', $row['triggered_at'],
                    $row['last_heartbeat_at'], $row['escalated_at'] ?? '', $row['notes'], $row['gmaps_url'],
                ]);
            }
            rewind($fh);
            $csv = (string) stream_get_contents($fh);
            fclose($fh);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="geosigap_sar_beacons_'.date('Ymd_His').'.csv"',
            ]);
        }

        if ($format === 'geojson') {
            $features = array_map(static fn ($row) => [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [$row['last_lng'], $row['last_lat']]],
                'properties' => $row,
            ], $rows);

            return response()->json([
                'type' => 'FeatureCollection',
                'generated_at' => date('c'),
                'source' => 'GEONOVA GEO-SIGAP AI - SAR Last-Known Location Beacon',
                'features' => $features,
            ]);
        }

        $summary = [
            'unresponsive_sar' => 0,
            'monitoring' => 0,
            'safe_dismissed' => 0,
            'rescued' => 0,
            'total' => count($rows),
        ];
        foreach ($rows as $r) {
            if (isset($summary[$r['status']])) {
                $summary[$r['status']]++;
            }
        }

        return response()->json([
            'ok' => true,
            'storage' => 'mysql',
            'schedule_policy' => [
                'phase_1' => 'Menit 0–1 (bunyi 1 menit), jeda 4 menit',
                'phase_2' => 'Menit 5–6 (bunyi 1 menit), jeda 4 menit',
                'phase_3' => 'Menit 10–13 (bunyi 3 menit) -> Eskalasi Prioritas Tim SAR',
                'failsafe' => 'Lokasi terakhir hanya dicatat untuk zona terdampak langsung (≤10 km) agar tepat sasaran',
            ],
            'summary' => $summary,
            'beacons' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->geoSigap->boot();

        $action = trim((string) $request->input('action', 'register_trigger'));
        $beaconUid = trim((string) $request->input('beacon_uid', ''));
        if ($beaconUid === '') {
            $beaconUid = 'SAR-'.date('YmdHis').'-'.substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $now = date('Y-m-d H:i:s');
        $lat = (float) ($request->input('last_lat') ?? $request->input('lat', -5.4292));
        $lng = (float) ($request->input('last_lng') ?? $request->input('lng', 105.2610));
        $eventLat = $request->input('event_lat');
        $eventLng = $request->input('event_lng');

        // Kebijakan Tim SAR: lokasi terakhir hanya dicatat/dieskalasi untuk perangkat <=10 km dari pusat kejadian
        if (in_array($action, ['register_trigger', 'escalate_sar'], true) && is_numeric($eventLat) && is_numeric($eventLng)) {
            $distKm = round(haversine_km($lat, $lng, (float) $eventLat, (float) $eventLng), 1);
            if ($distKm > 10.0) {
                return response()->json([
                    'ok' => true,
                    'recorded' => false,
                    'skipped_reason' => 'outside_sar_radius_10km',
                    'distance_km' => $distKm,
                    'message' => "Perangkat berada di luar radius SAR langsung ({$distKm} km > 10 km). Tidak perlu pencatatan lokasi terakhir Tim SAR.",
                ]);
            }
        }

        if ($action === 'dismiss_safe') {
            $beacon = SarBeacon::where('beacon_uid', $beaconUid)->first();
            if ($beacon) {
                $beacon->update([
                    'status' => 'safe_dismissed',
                    'dismissed_at' => $now,
                    'last_heartbeat_at' => $now,
                    'notes' => trim((string) $request->input('notes', 'Pengguna mengonfirmasi selamat.')),
                ]);
            }

            return response()->json(['ok' => true, 'recorded' => true, 'beacon_uid' => $beaconUid, 'status' => 'safe_dismissed']);
        }

        if ($action === 'mark_rescued') {
            SarBeacon::where('beacon_uid', $beaconUid)->update([
                'status' => 'rescued',
                'last_heartbeat_at' => $now,
                'notes' => trim((string) $request->input('notes', 'Ditangani oleh Tim SAR.')),
            ]);

            return response()->json(['ok' => true, 'recorded' => true, 'beacon_uid' => $beaconUid, 'status' => 'rescued']);
        }

        $status = $action === 'escalate_sar' ? 'unresponsive_sar' : 'monitoring';
        $phase = $action === 'escalate_sar' ? 4 : max(1, min(4, (int) $request->input('alarm_phase', 1)));

        $beacon = SarBeacon::updateOrCreate(
            ['beacon_uid' => $beaconUid],
            [
                'source_platform' => trim((string) $request->input('source_platform', 'android_apk')),
                'user_label' => trim((string) $request->input('user_label', 'Warga GEO-SIGAP')),
                'device_info' => trim((string) $request->input('device_info', '')),
                'event_id' => trim((string) $request->input('event_id', '')),
                'event_title' => trim((string) $request->input('event_title', 'Peringatan Bencana Geologi')),
                'hazard_type' => trim((string) $request->input('hazard_type', 'volcano')),
                'last_lat' => $lat,
                'last_lng' => $lng,
                'location_label' => trim((string) $request->input('location_label', sprintf('%.5f, %.5f', $lat, $lng))),
                'accuracy_m' => is_numeric($request->input('accuracy_m')) ? (int) $request->input('accuracy_m') : null,
                'battery_pct' => is_numeric($request->input('battery_pct')) ? (int) $request->input('battery_pct') : null,
                'schedule_mode' => trim((string) $request->input('schedule_mode', 'standard_13m')),
                'alarm_phase' => $phase,
                'status' => $status,
                'notes' => trim((string) $request->input('notes', '')),
                'triggered_at' => $now,
                'last_heartbeat_at' => $now,
                'escalated_at' => $status === 'unresponsive_sar' ? $now : null,
            ]
        );

        return response()->json([
            'ok' => true,
            'recorded' => true,
            'beacon_uid' => $beacon->beacon_uid,
            'status' => $beacon->status,
            'message' => 'Lokasi terakhir berhasil dicatat ke MySQL Tim SAR.',
        ]);
    }
}

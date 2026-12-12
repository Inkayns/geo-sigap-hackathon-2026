<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AlertDispatchLog;
use App\Services\AlertSignalService;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BroadcastController extends Controller
{
    public function __construct(
        private readonly GeoSigapService $geoSigap,
        private readonly AlertSignalService $signals
    ) {}

    public function logs(): JsonResponse
    {
        $this->geoSigap->boot();
        $logs = AlertDispatchLog::orderByDesc('id')->limit(30)->get();

        return response()->json(['ok' => true, 'logs' => $logs]);
    }

    public function broadcast(Request $request): JsonResponse
    {
        $db = $this->geoSigap->mysqli();
        if (! $db) {
            return response()->json(['ok' => false, 'message' => 'Koneksi MySQL tidak tersedia.'], 500);
        }
        ensure_citizens_registry_table($db);

        $level = max(1, min(4, (int) $request->input('level', 4)));
        $volcanoName = trim((string) $request->input('volcano_name', 'G. Merapi'));
        $volcanoLat = (float) $request->input('volcano_lat', -7.5410);
        $volcanoLng = (float) $request->input('volcano_lng', 110.4460);
        $sendLive = (bool) $request->input('send_live', false);
        $extraWa = trim((string) $request->input('extra_wa', ''));
        $extraEmail = trim((string) $request->input('extra_email', ''));
        $extraZone = (string) $request->input('extra_zone', 'zona_1_dekat');
        if (! in_array($extraZone, ['zona_1_dekat', 'zona_2_penyangga', 'zona_3_regional', 'zona_4_jauh'], true)) {
            $extraZone = 'zona_1_dekat';
        }

        $profile = pvmbg_level_profile($level);
        $eventTitle = "{$volcanoName} — {$profile['label']}";
        $baseUrl = rtrim((string) config('geosigap.site_url', url('/')), '/');
        $citizens = get_all_citizens($db, 'all', 0, '');
        $affectedZones = find_population_zones_for_volcano($db, $volcanoName);
        $volRes = magma_get('volcano');
        $allVolcanoes = $volRes['items'] ?? [];

        $buckets = [
            'zona_1_dekat' => [],
            'zona_2_penyangga' => [],
            'zona_3_regional' => [],
            'zona_4_jauh' => [],
        ];

        foreach ($citizens as $c) {
            $dist = round(haversine_km((float) $c['latitude'], (float) $c['longitude'], $volcanoLat, $volcanoLng), 1);
            $c['distance_to_volcano_km'] = $dist;
            $tier = classify_volcano_distance_zone($dist);
            $c['zone_tier'] = $tier;
            $buckets[$tier][] = $c;
        }
        foreach ($buckets as $k => $arr) {
            usort($buckets[$k], static fn ($a, $b) => $a['distance_to_volcano_km'] <=> $b['distance_to_volcano_km']);
        }

        $buildMessage = static function (array $citizen, string $tier) use (
            $level, $volcanoName, $baseUrl, $affectedZones, $allVolcanoes
        ): array {
            $regionLabel = "Kec. {$citizen['kecamatan']}, {$citizen['desa']}";
            $dist = (float) $citizen['distance_to_volcano_km'];

            if ($level === 1) {
                $scored = [];
                foreach ($allVolcanoes as $v) {
                    $d = haversine_km((float) $citizen['latitude'], (float) $citizen['longitude'], (float) $v['lat'], (float) $v['lng']);
                    $v['distance_km'] = round($d, 1);
                    $v['_dist_km'] = $v['distance_km'];
                    $scored[] = $v;
                }
                usort($scored, static fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
                $inRadius = array_values(array_filter($scored, static fn ($v) => $v['distance_km'] <= 150.0));
                $isFarNormal = count($inRadius) === 0;
                $shown = $isFarNormal ? array_slice($scored, 0, 2) : array_slice($inRadius, 0, 5);
                $waText = format_wa_normal_daily($regionLabel, 150, $shown, $isFarNormal, $citizen, $baseUrl);

                return [
                    'should_notify' => true,
                    'should_alarm' => false,
                    'alarm_level' => 0,
                    'sar_tracking_active' => false,
                    'mode' => $isFarNormal ? 'normal_far_zone' : 'normal_radius_150km',
                    'badge' => $isFarNormal ? 'INFO HARIAN NORMAL (>150 KM · AMAN)' : 'INFO HARIAN NORMAL (RADIUS 150 KM)',
                    'headline' => "Kondisi Stabil & Normal di Sekitar {$regionLabel}",
                    'wa' => $waText,
                    'email_plain' => wa_to_plain_email($waText),
                    'subject' => "[GEO-SIGAP AI] Info Harian Normal — {$regionLabel}",
                ];
            }

            return format_wa_by_level_and_zone($level, $tier, $volcanoName, $regionLabel, $dist, $citizen, $affectedZones, $baseUrl);
        };

        $syntheticDefaults = [
            'zona_1_dekat' => ['kecamatan' => 'Sekitar Kawah', 'desa' => 'Desa Lereng Atas', 'latitude' => $volcanoLat + 0.05, 'longitude' => $volcanoLng + 0.02, 'titik_kumpul_resmi' => 'Posko Evakuasi Kecamatan Terdekat', 'titik_kumpul_lat' => $volcanoLat + 0.12, 'titik_kumpul_lng' => $volcanoLng + 0.04, 'distance_to_volcano_km' => 6.4],
            'zona_2_penyangga' => ['kecamatan' => 'Penyangga Lereng', 'desa' => 'Desa Wilayah Penyangga', 'latitude' => $volcanoLat + 0.22, 'longitude' => $volcanoLng + 0.08, 'titik_kumpul_resmi' => 'Lapangan Kecamatan Penyangga', 'titik_kumpul_lat' => $volcanoLat + 0.22, 'titik_kumpul_lng' => $volcanoLng + 0.08, 'distance_to_volcano_km' => 26.5],
            'zona_3_regional' => ['kecamatan' => 'Wilayah Regional', 'desa' => 'Kelurahan Kota Sekitar', 'latitude' => $volcanoLat + 0.78, 'longitude' => $volcanoLng + 0.20, 'titik_kumpul_resmi' => 'Alun-Alun Kota Regional', 'titik_kumpul_lat' => $volcanoLat + 0.78, 'titik_kumpul_lng' => $volcanoLng + 0.20, 'distance_to_volcano_km' => 88.0],
            'zona_4_jauh' => ['kecamatan' => 'Banjarmasin Tengah', 'desa' => 'Kel. Kertak Baru', 'latitude' => -3.3194, 'longitude' => 114.5908, 'titik_kumpul_resmi' => 'Taman Siring 0 KM Banjarmasin', 'titik_kumpul_lat' => -3.3212, 'titik_kumpul_lng' => 114.5945, 'distance_to_volcano_km' => 656.3],
        ];

        $zonePreviews = [];
        foreach (['zona_1_dekat', 'zona_2_penyangga', 'zona_3_regional', 'zona_4_jauh'] as $tier) {
            $sample = $buckets[$tier][0] ?? $syntheticDefaults[$tier];
            $zonePreviews[$tier] = $buildMessage($sample, $tier);
        }

        $liveDeliveries = [];
        $waSentLiveCount = 0;
        $emailSentLiveCount = 0;
        $notifiedCitizens = 0;
        $skippedSafeCitizens = 0;

        foreach ($buckets as $tier => $list) {
            foreach ($list as $c) {
                $msg = $buildMessage($c, $tier);
                if (empty($msg['should_notify'])) {
                    $skippedSafeCitizens++;
                    continue;
                }
                $notifiedCitizens++;
                if ($sendLive && ! empty($c['is_verified_live'])) {
                    $wRes = send_fonnte_direct((string) $c['no_wa'], $msg['wa']);
                    $st = (string) ($wRes['status'] ?? 'error');
                    AlertDispatchLog::create([
                        'event_ref' => $eventTitle,
                        'hazard_type' => 'volcano',
                        'citizen_id' => (int) $c['id'],
                        'zone_id' => (int) $c['zone_id'],
                        'delivery_mode' => $msg['mode'],
                        'channel' => 'wa_live',
                        'target_contact' => (string) $c['no_wa'],
                        'message_preview' => mb_substr($msg['wa'], 0, 500),
                        'delivery_status' => $st,
                        'error_message' => (string) ($wRes['error'] ?? ''),
                    ]);
                    if (! empty($wRes['ok'])) {
                        $waSentLiveCount++;
                    }
                    $liveDeliveries[] = [
                        'nama' => $c['nama_lengkap'],
                        'mode' => $msg['mode'],
                        'channel' => 'WhatsApp',
                        'target' => '+'.$c['no_wa'],
                        'ok' => ! empty($wRes['ok']),
                        'status' => $st,
                    ];

                    if (! empty($c['email'])) {
                        $eRes = send_email_smtp((string) $c['email'], $msg['subject'], (string) ($msg['email_plain'] ?? $msg['wa']));
                        $est = (string) ($eRes['status'] ?? 'error');
                        AlertDispatchLog::create([
                            'event_ref' => $eventTitle,
                            'hazard_type' => 'volcano',
                            'citizen_id' => (int) $c['id'],
                            'zone_id' => (int) $c['zone_id'],
                            'delivery_mode' => $msg['mode'],
                            'channel' => 'email_live',
                            'target_contact' => (string) $c['email'],
                            'message_preview' => $msg['subject'],
                            'delivery_status' => $est,
                            'error_message' => (string) ($eRes['error'] ?? ''),
                        ]);
                        if (! empty($eRes['ok']) && $est === 'sent_live_smtp') {
                            $emailSentLiveCount++;
                        }
                        $liveDeliveries[] = [
                            'nama' => $c['nama_lengkap'],
                            'mode' => $msg['mode'],
                            'channel' => 'Email',
                            'target' => $c['email'],
                            'ok' => ! empty($eRes['ok']) && $est === 'sent_live_smtp',
                            'status' => $est,
                        ];
                    }
                }
            }
        }

        AlertDispatchLog::create([
            'event_ref' => $eventTitle,
            'hazard_type' => 'volcano',
            'citizen_id' => null,
            'zone_id' => null,
            'delivery_mode' => "level_{$level}_4zona",
            'channel' => 'sql_4zone_engine',
            'target_contact' => "{$notifiedCitizens} target aktif · {$skippedSafeCitizens} aman dilewati",
            'message_preview' => sprintf(
                'Z1(<=10km): %d | Z2(10-50km): %d | Z3(50-150km): %d | Z4(>150km): %d | SAR hanya Z1',
                count($buckets['zona_1_dekat']),
                count($buckets['zona_2_penyangga']),
                count($buckets['zona_3_regional']),
                count($buckets['zona_4_jauh'])
            ),
            'delivery_status' => 'logged_sql',
            'error_message' => '',
        ]);

        $primaryPreview = $zonePreviews[$extraZone] ?? $zonePreviews['zona_1_dekat'];
        if ($extraWa !== '') {
            $normExtra = normalize_id_phone($extraWa) ?? '';
            if (strlen($normExtra) >= 10) {
                $wRes = send_fonnte_direct($normExtra, $primaryPreview['wa']);
                if (! empty($wRes['ok'])) {
                    $waSentLiveCount++;
                }
                $liveDeliveries[] = [
                    'nama' => 'WA Penguji',
                    'mode' => $primaryPreview['mode'],
                    'channel' => 'WhatsApp',
                    'target' => '+'.$normExtra,
                    'ok' => ! empty($wRes['ok']),
                    'status' => (string) ($wRes['status'] ?? 'error'),
                    'error' => $wRes['error'] ?? null,
                ];
            } else {
                $liveDeliveries[] = [
                    'nama' => 'WA Penguji',
                    'mode' => $primaryPreview['mode'],
                    'channel' => 'WhatsApp',
                    'target' => $extraWa,
                    'ok' => false,
                    'status' => 'format_nomor_salah',
                    'error' => 'Gunakan format 08... atau 628...',
                ];
            }
        }

        if ($extraEmail !== '') {
            if (filter_var($extraEmail, FILTER_VALIDATE_EMAIL)) {
                $eRes = send_email_smtp($extraEmail, $primaryPreview['subject'], (string) ($primaryPreview['email_plain'] ?? $primaryPreview['wa']));
                if (! empty($eRes['ok']) && ($eRes['status'] ?? '') === 'sent_live_smtp') {
                    $emailSentLiveCount++;
                }
                $liveDeliveries[] = [
                    'nama' => 'Email Penguji',
                    'mode' => $primaryPreview['mode'],
                    'channel' => 'Email',
                    'target' => $extraEmail,
                    'ok' => ! empty($eRes['ok']) && ($eRes['status'] ?? '') === 'sent_live_smtp',
                    'status' => (string) ($eRes['status'] ?? 'error'),
                    'error' => $eRes['error'] ?? ($eRes['note'] ?? null),
                ];
            } else {
                $liveDeliveries[] = [
                    'nama' => 'Email Penguji',
                    'mode' => $primaryPreview['mode'],
                    'channel' => 'Email',
                    'target' => $extraEmail,
                    'ok' => false,
                    'status' => 'format_email_salah',
                    'error' => 'Format alamat email tidak valid',
                ];
            }
        }

        $signalId = null;
        if ($level >= 2) {
            $signalId = $this->signals->emit($level, $volcanoName, $volcanoLat, $volcanoLng, $eventTitle, 120);
        } else {
            $this->signals->clear();
        }

        return response()->json([
            'ok' => true,
            'signal_id' => $signalId,
            'event_title' => $eventTitle,
            'level' => $level,
            'sar_only_within_km' => 10,
            'segmentation' => [
                'total_citizens_sql' => count($citizens),
                'zona_1_dekat_count' => count($buckets['zona_1_dekat']),
                'zona_2_penyangga_count' => count($buckets['zona_2_penyangga']),
                'zona_3_regional_count' => count($buckets['zona_3_regional']),
                'zona_4_jauh_count' => count($buckets['zona_4_jauh']),
                'notified_count' => $notifiedCitizens,
                'skipped_safe_count' => $skippedSafeCitizens,
                'live_wa_sent' => $waSentLiveCount,
                'live_email_sent' => $emailSentLiveCount,
            ],
            'previews' => $zonePreviews,
            'live_deliveries' => $liveDeliveries,
        ]);
    }
}

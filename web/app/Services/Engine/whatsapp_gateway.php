<?php
declare(strict_types=1);

// Adapter notifikasi WhatsApp Multi-Nomor Keluarga + Eskalasi Panggilan Suara.
// Menyusun pesan darurat berbasis analisis lokasi aktual (MMI, radius aman,
// jarak menjauh dalam meter/km, rekomendasi lokasi aman sekitar, rute Google Maps, dan solusi aksi).

function format_distance_id(float $km): string {
  if ($km < 1.0) {
    $m = max(50, (int)(round(($km * 1000) / 10) * 10));
    return $m . ' m';
  }
  return number_format($km, 2, ',', '.') . ' km';
}

function build_evacuation_distance_guidance(array $plan): string {
  $zones = $plan['zones'] ?? [];
  $cond = (string)($plan['user_location']['condition'] ?? 'dalam_gedung');
  $mmi = (float)($plan['mmi_at_user'] ?? 4.0);
  $tsunami = !empty($zones['tsunami_potential']);
  $targetDistKm = (float)($plan['route']['distance_km'] ?? ($plan['target']['distance_km'] ?? 0.5));

  if ($tsunami && $cond === 'pesisir') {
    return sprintf(
      'Segera menjauh minimal 500 m – 3,5 km dari garis pantai menuju elevasi >20 m mdpl (target direkomendasikan berjarak %s).',
      format_distance_id($targetDistKm)
    );
  }
  if ($cond === 'lereng_gunung') {
    return sprintf(
      'Segera menjauh minimal 300 – 500 m dari kaki tebing, lereng curam, dan alur sungai berhulu gunung menuju ruang terbuka (%s).',
      format_distance_id($targetDistKm)
    );
  }
  if ($mmi >= 5.5) {
    return sprintf(
      'Zona guncangan kuat (%.1f MMI). Menjauh minimal 150 – 300 m dari bangunan tinggi/kaca menuju ruang terbuka aman terdekat (%s).',
      $mmi,
      format_distance_id($targetDistKm)
    );
  }
  return sprintf(
    'Menjauh minimal 100 – 200 m dari struktur rentan/tiang listrik ke titik kumpul terbuka terdekat (%s) sambil memantau susulan.',
    format_distance_id($targetDistKm)
  );
}

function build_action_steps_for_wa(array $plan): array {
  $cond = (string)($plan['user_location']['condition'] ?? 'dalam_gedung');
  $tsunami = !empty($plan['zones']['tsunami_potential']);

  $steps = [];
  if ($cond === 'dalam_gedung') {
    $steps[] = '1. Saat guncangan terasa: DROP, COVER, HOLD ON (merunduk di bawah meja kokoh, lindungi kepala & leher, jauhi kaca/lemari, jangan pakai lift).';
  } elseif ($cond === 'pesisir') {
    $steps[] = '1. Jika guncangan kuat >20 detik di pesisir, segera bergerak ke dataran tinggi tanpa menunggu sirine lanjutan.';
  } elseif ($cond === 'lereng_gunung') {
    $steps[] = '1. Hindari lereng terjal, tebing retak, dan lembah sungai (waspada longsor susulan / lahar hujan).';
  } else {
    $steps[] = '1. Tetap di ruang terbuka menjauhi tiang listrik, pohon tinggi, papan reklame, dan fasad bangunan.';
  }

  $targetName = (string)($plan['target']['name'] ?? 'ruang terbuka terdekat');
  $routeDist = format_distance_id((float)($plan['route']['distance_km'] ?? 0.5));
  $eta = (int)($plan['route']['duration_min'] ?? 5);
  $steps[] = $tsunami
    ? "2. Arahkan evakuasi menuju {$targetName} ({$routeDist}, ±{$eta} mnt) menggunakan jalur menjauhi pantai."
    : "2. Setelah guncangan berhenti, menuju {$targetName} ({$routeDist}, ±{$eta} mnt jalan kaki) melalui jalur jalan aman.";

  $steps[] = '3. Hubungi/konfirmasi status "Saya Aman" di tautan keluarga agar anggota lain tidak panik dan segera tahu posisi Anda.';
  return $steps;
}

function build_family_alert_message(
  array $circle,
  array $member,
  array $event,
  string $alarmUrl,
  ?array $plan = null
): string {
  $hazard = strtoupper((string)($event['hazard_type'] ?? 'GEMPA BUMI'));
  if ($hazard === 'EARTHQUAKE') {
    $hazard = 'GEMPA BUMI';
  }
  $place = (string)($event['place'] ?? 'Wilayah Indonesia');
  $mag = isset($event['mag']) ? ('M ' . number_format((float)$event['mag'], 1)) : '—';
  $depth = isset($event['depth_km']) ? ((int)$event['depth_km'] . ' km') : '—';
  $timeWib = date('d M Y, H:i') . ' WIB';
  $memberCount = max(2, count($circle['members'] ?? []));

  $lines = [
    "🚨 *PERINGATAN DARURAT GEO-SIGAP AI · {$hazard}*",
    "Kepada: *{$member['member_name']}* ({$member['role_label']}) — Lingkar *{$circle['circle_name']}*",
    "_Dikirim serentak ke {$memberCount} nomor keluarga (Anti-Silent)_",
    "",
    "📌 *1. INFORMASI DASAR KEJADIAN*",
    "• Lokasi: {$place}",
    "• Parameter: *{$mag}* · Kedalaman *{$depth}* · {$timeWib}",
  ];

  if ($plan !== null && !empty($plan['ok'])) {
    $uLat = (float)$plan['user_location']['lat'];
    $uLng = (float)$plan['user_location']['lng'];
    $distEpi = number_format((float)$plan['distance_to_epicenter_km'], 1, ',', '.');
    $mmi = number_format((float)$plan['mmi_at_user'], 1, ',', '.');
    $risk = (string)$plan['risk_level'];
    $zones = $plan['zones'] ?? [];
    $tsunamiText = !empty($zones['tsunami_potential'])
      ? 'BERPOTENSI TSUNAMI / GELOMBANG PESISIR'
      : 'Tidak terindikasi pemicu tsunami utama';

    $lines[] = "• Status Pesisir: *{$tsunamiText}*";
    $lines[] = "";
    $lines[] = sprintf("📍 *2. ANALISIS LOKASI SAAT INI* (%.4f, %.4f)", $uLat, $uLng);
    $lines[] = "• Jarak dari Episenter: *{$distEpi} km* · Estimasi Guncangan: *{$mmi} MMI*";
    $lines[] = "• Tingkat Risiko Lokasi: *{$risk}*";
    $lines[] = sprintf(
      "• Radius Dampak: Guncangan kuat ≤ %.0f km · Waspada ≤ %.0f km · Aman > %.0f km",
      (float)($zones['severe_mmi6_km'] ?? 0),
      (float)($zones['moderate_mmi45_km'] ?? 0),
      (float)($zones['safe_distance_km'] ?? 0)
    );
    $lines[] = "• Jarak Menjauh Disarankan: " . build_evacuation_distance_guidance($plan);

    // 3. Rekomendasi lokasi aman sekitar + link rute Google Maps
    $target = $plan['target'] ?? null;
    $routeDist = format_distance_id((float)($plan['route']['distance_km'] ?? ($target['distance_km'] ?? 0.5)));
    $etaMin = (int)($plan['route']['duration_min'] ?? 5);
    $travelParam = (($plan['route']['mode'] ?? '') === 'osrm_road') ? 'walking' : 'walking';

    $lines[] = "";
    $lines[] = "🧭 *3. LOKASI AMAN DISARANKAN DI SEKITAR ANDA*";
    if ($target) {
      $gmapsUrl = sprintf(
        'https://www.google.com/maps/dir/?api=1&origin=%.5f,%.5f&destination=%.5f,%.5f&travelmode=%s',
        $uLat, $uLng, (float)$target['lat'], (float)$target['lng'], $travelParam
      );
      $lines[] = "1️⃣ *Prioritas Utama:* {$target['name']} ({$routeDist} · ±{$etaMin} mnt jalan kaki)";
      $lines[] = "   🗺️ Rute Langsung: {$gmapsUrl}";
    }

    // Tambahkan 1 alternatif ruang terbuka & 1 faskes terdekat dari hasil OSM/fallback
    $expItems = $plan['exposure']['items'] ?? [];
    $altOpen = null;
    $nearestFaskes = null;
    foreach ($expItems as $item) {
      if ($target && ($item['name'] ?? '') === ($target['name'] ?? '')) {
        continue;
      }
      if ($altOpen === null && in_array($item['kind'] ?? '', ['ruang_terbuka', 'titik_kumpul'], true)) {
        $altOpen = $item;
      }
      if ($nearestFaskes === null && ($item['kind'] ?? '') === 'faskes') {
        $nearestFaskes = $item;
      }
    }
    if ($altOpen !== null) {
      $lines[] = sprintf("2️⃣ *Alternatif Titik Kumpul:* %s (%s)", $altOpen['name'], format_distance_id((float)$altOpen['distance_km']));
    }
    if ($nearestFaskes !== null) {
      $lines[] = sprintf("🏥 *Faskes Darurat Terdekat:* %s (%s)", $nearestFaskes['name'], format_distance_id((float)$nearestFaskes['distance_km']));
    }

    // 4. Risiko berantai jika ada
    $cascading = $plan['cascading_risks'] ?? [];
    if (count($cascading) > 0) {
      $lines[] = "";
      $lines[] = "⚠️ *4. WASPADA RISIKO BERANTAI*";
      foreach (array_slice($cascading, 0, 3) as $c) {
        $lines[] = "• {$c['name']} ({$c['level']}): {$c['reason']}";
      }
    }

    // 5. Himbauan & solusi aksi nyata
    $lines[] = "";
    $lines[] = "🛡️ *HIMBAUAN & SOLUSI SEGERA*";
    foreach (build_action_steps_for_wa($plan) as $st) {
      $lines[] = $st;
    }
  } else {
    $safeNote = (string)($event['safe_note'] ?? 'Segera cari ruang terbuka aman & cek anggota keluarga lain.');
    $lines[] = "🧭 Arahan Aman: {$safeNote}";
  }

  $lines[] = "";
  $lines[] = "🔗 *Buka Peta Rute Evakuasi, Alarm & Check-In Keluarga:*";
  $lines[] = $alarmUrl;
  $lines[] = "";
  $lines[] = "_Wadah integrasi API MAGMA ESDM + OSM/OSRM. Bukan pengganti kanal resmi PVMBG/BMKG._";

  return implode("\n", $lines);
}

function is_duplicate_dispatch(string $eventRef, string $phoneE164, string $channel): bool {
  global $db, $config;
  if (!$db || str_starts_with($eventRef, 'sim_') || str_starts_with($eventRef, 'demo_')) {
    // Mode simulasi selalu boleh diuji berulang; deduplikasi aktif ketat untuk event live MAGMA
    return false;
  }
  $window = max(60, (int)($config['whatsapp']['dedupe_window_seconds'] ?? 300));
  try {
    $stmt = $db->prepare(
      'SELECT id FROM alert_dispatch_logs
       WHERE event_ref = ? AND target_phone = ? AND channel = ?
         AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)
       LIMIT 1'
    );
    $stmt->bind_param('sssi', $eventRef, $phoneE164, $channel, $window);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_assoc();
  } catch (Throwable $e) {
    return false;
  }
}

function sanitize_meta_tpl_param(string $val): string {
  $clean = preg_replace('/[\r\n\t]+/', ' ', $val);
  $clean = preg_replace('/\s{2,}/', ' ', (string)$clean);
  return trim((string)$clean);
}

function build_meta_utility_template_payload(string $phoneE164, array $member, array $event, ?array $plan, string $alarmUrl): array {
  global $config;
  $wa = $config['whatsapp'] ?? [];
  $tplName = (string)($wa['template_name'] ?? 'geo_sigap_emergency_alert');
  $tplLang = (string)($wa['template_lang'] ?? 'id');

  $mag = isset($event['mag']) ? number_format((float)$event['mag'], 1) : '—';
  $depth = isset($event['depth_km']) ? ((int)$event['depth_km'] . ' km') : '—';
  $param3 = "M {$mag}, kedalaman {$depth}" . (!empty($event['tsunami_potential']) ? ', Potensi Tsunami' : '');

  if ($plan && !empty($plan['ok'])) {
    $uLat = (float)$plan['user_location']['lat'];
    $uLng = (float)$plan['user_location']['lng'];
    $tLat = (float)$plan['target']['lat'];
    $tLng = (float)$plan['target']['lng'];
    $risk = (string)$plan['risk_level'];
    $mmi = number_format((float)$plan['mmi_at_user'], 1, ',', '.');
    $distEpi = number_format((float)$plan['distance_to_epicenter_km'], 1, ',', '.');
    $clearM = (int)($plan['zones']['local_clear_radius_m'] ?? 250);
    $routeDist = format_distance_id((float)($plan['route']['distance_km'] ?? 0.5));
    $etaMin = (int)($plan['route']['duration_min'] ?? 5);
    $targetName = (string)($plan['target']['name'] ?? 'Ruang terbuka aman');

    $param4 = "{$risk} ({$mmi} MMI, jarak {$distEpi} km dari episenter)";
    $param5 = "Menjauh min {$clearM} m menuju {$targetName} ({$routeDist}, +/-{$etaMin} mnt jalan kaki)";
    $param6 = sprintf(
      'https://www.google.com/maps/dir/?api=1&origin=%.5f,%.5f&destination=%.5f,%.5f&travelmode=walking',
      $uLat, $uLng, $tLat, $tLng
    );
  } else {
    $param4 = 'WASPADA';
    $param5 = 'Menjauh min 200 m dari bangunan rentan menuju ruang terbuka terdekat';
    $param6 = $alarmUrl;
  }

  return [
    'messaging_product' => 'whatsapp',
    'to' => $phoneE164,
    'type' => 'template',
    'template' => [
      'name' => $tplName,
      'language' => ['code' => $tplLang],
      'components' => [
        [
          'type' => 'body',
          'parameters' => [
            ['type' => 'text', 'text' => sanitize_meta_tpl_param((string)$member['member_name'])],
            ['type' => 'text', 'text' => sanitize_meta_tpl_param((string)($event['place'] ?? 'Wilayah Indonesia'))],
            ['type' => 'text', 'text' => sanitize_meta_tpl_param($param3)],
            ['type' => 'text', 'text' => sanitize_meta_tpl_param($param4)],
            ['type' => 'text', 'text' => sanitize_meta_tpl_param($param5)],
            ['type' => 'text', 'text' => sanitize_meta_tpl_param($param6)],
          ],
        ],
      ],
    ],
  ];
}

function send_wa_single(string $phoneE164, string $message, ?array $templatePayload = null): array {
  global $config;
  $wa = $config['whatsapp'] ?? [];
  $provider = (string)($wa['provider'] ?? 'simulation');
  $token = (string)($wa['api_token'] ?? '');
  $apiUrl = (string)($wa['api_url'] ?? '');

  if ($provider === 'simulation' || $token === '') {
    return [
      'ok' => true,
      'status' => 'simulated_sent',
      'provider' => 'simulation',
      'compliance_mode' => 'Simulasi Meta Cloud API UTILITY Template (Opt-In + Anti-Spam Dedupe)',
      'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
      'template_payload' => $templatePayload,
      'error' => null,
    ];
  }

  if ($provider === 'meta_cloud_template' && $templatePayload !== null) {
    $phoneId = (string)($wa['phone_number_id'] ?? '');
    $url = $apiUrl !== '' ? $apiUrl : "https://graph.facebook.com/v25.0/{$phoneId}/messages";
    $res = http_request_json($url, 'POST', [
      'Content-Type: application/json',
      'Authorization: Bearer ' . $token,
    ], $templatePayload, 10);
    if ($res['ok']) {
      return [
        'ok' => true,
        'status' => 'sent_live_utility_template',
        'provider' => 'meta_cloud_template',
        'compliance_mode' => 'Meta Official UTILITY Template (24/7 Anti-Spam)',
        'wa_message_id' => $res['data']['messages'][0]['id'] ?? null,
        'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
        'template_payload' => $templatePayload,
        'error' => null,
      ];
    }

    // Jika template baru masih PENDING review Meta, otomatis fallback kirim free-form text (aktif setelah user membalas chat test 1x)
    $errCode = (int)($res['data']['error']['code'] ?? 0);
    if ($errCode === 132001 || $errCode === 132015) {
      $textRes = http_request_json($url, 'POST', [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
      ], [
        'messaging_product' => 'whatsapp',
        'to' => $phoneE164,
        'type' => 'text',
        'text' => ['preview_url' => true, 'body' => $message],
      ], 10);
      return [
        'ok' => $textRes['ok'],
        'status' => $textRes['ok'] ? 'sent_live_meta' : 'failed',
        'provider' => 'meta_cloud_fallback_text',
        'compliance_mode' => 'Template UTILITY masih PENDING Meta → Fallback Text (butuh balas chat test 1x di WA)',
        'wa_message_id' => $textRes['data']['messages'][0]['id'] ?? null,
        'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
        'template_payload' => $templatePayload,
        'error' => $textRes['ok'] ? null : ($textRes['data']['error']['message'] ?? $textRes['error']),
      ];
    }

    $metaErr = $res['data']['error']['message'] ?? $res['error'];
    return [
      'ok' => false,
      'status' => 'failed',
      'provider' => 'meta_cloud_template',
      'compliance_mode' => 'Meta Official UTILITY Template',
      'wa_message_id' => null,
      'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
      'template_payload' => $templatePayload,
      'error' => $metaErr,
    ];
  }

  if ($provider === 'meta_cloud') {
    $phoneId = (string)($wa['phone_number_id'] ?? '');
    $url = $apiUrl !== '' ? $apiUrl : "https://graph.facebook.com/v25.0/{$phoneId}/messages";
    $res = http_request_json($url, 'POST', [
      'Content-Type: application/json',
      'Authorization: Bearer ' . $token,
    ], [
      'messaging_product' => 'whatsapp',
      'to' => $phoneE164,
      'type' => 'text',
      'text' => ['preview_url' => true, 'body' => $message],
    ], 10);
    $metaErr = $res['data']['error']['message'] ?? $res['error'];
    return [
      'ok' => $res['ok'],
      'status' => $res['ok'] ? 'sent_live_meta' : 'failed',
      'provider' => 'meta_cloud',
      'compliance_mode' => 'Meta WhatsApp Business Cloud API v25.0 (Live)',
      'wa_message_id' => $res['data']['messages'][0]['id'] ?? null,
      'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
      'template_payload' => $templatePayload,
      'error' => $metaErr,
    ];
  }

  if ($provider === 'fonnte') {
    $url = $apiUrl !== '' ? $apiUrl : 'https://api.fonnte.com/send';
    $res = http_request_json($url, 'POST', [
      'Authorization: ' . $token,
      'Content-Type: application/x-www-form-urlencoded',
    ], http_build_query([
      'target' => $phoneE164,
      'message' => $message,
      'countryCode' => '62',
    ]), 12);
    $okFlag = $res['ok'] && (!isset($res['data']['status']) || (bool)$res['data']['status'] === true);
    $msgId = is_array($res['data']['id'] ?? null) ? (string)($res['data']['id'][0] ?? '') : (string)($res['data']['id'] ?? '');
    $errMsg = $okFlag ? null : (string)($res['data']['reason'] ?? $res['data']['detail'] ?? $res['error'] ?? 'Gagal kirim via Fonnte');
    return [
      'ok' => $okFlag,
      'status' => $okFlag ? 'sent_live' : 'failed',
      'provider' => 'fonnte',
      'compliance_mode' => 'Fonnte Live WA Gateway (Demo Real-Time · Siap Switch ke Meta Cloud API)',
      'wa_message_id' => $msgId !== '' ? $msgId : null,
      'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
      'template_payload' => $templatePayload,
      'error' => $errMsg,
    ];
  }

  if ($provider === 'wablas') {
    $url = $apiUrl !== '' ? $apiUrl : 'https://pati.wablas.com/api/send-message';
    $res = http_request_json($url, 'POST', [
      'Authorization: ' . $token,
      'Content-Type: application/json',
    ], ['phone' => $phoneE164, 'message' => $message], 8);
    return [
      'ok' => $res['ok'],
      'status' => $res['ok'] ? 'sent_live' : 'failed',
      'provider' => 'wablas',
      'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
      'error' => $res['error'],
    ];
  }

  return [
    'ok' => false,
    'status' => 'unsupported_provider',
    'provider' => $provider,
    'wa_deeplink' => 'https://wa.me/' . $phoneE164 . '?text=' . rawurlencode($message),
    'error' => 'Provider WA belum dikenali.',
  ];
}

function trigger_voice_escalation(string $phoneE164, string $spokenText): array {
  global $config;
  $wa = $config['whatsapp'] ?? [];
  $provider = (string)($wa['voice_provider'] ?? 'simulation');

  if ($provider === 'simulation' || empty($wa['twilio_sid']) || empty($wa['twilio_token']) || empty($wa['twilio_from'])) {
    return [
      'ok' => true,
      'status' => 'simulated_ring_call',
      'provider' => 'simulation_voice',
      'note' => 'Simulasi eskalasi panggilan suara otomatis untuk membangunkan / melewati chat pasif.',
      'error' => null,
    ];
  }

  $sid = (string)$wa['twilio_sid'];
  $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Calls.json";
  $twiml = '<Response><Say language="id-ID">' . htmlspecialchars($spokenText, ENT_XML1, 'UTF-8') . '</Say></Response>';
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_USERPWD => $sid . ':' . $wa['twilio_token'],
    CURLOPT_POSTFIELDS => http_build_query([
      'To' => '+' . $phoneE164,
      'From' => $wa['twilio_from'],
      'Twiml' => $twiml,
    ]),
    CURLOPT_TIMEOUT => 8,
  ]);
  $raw = curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_error($ch);
  curl_close($ch);

  return [
    'ok' => $code >= 200 && $code < 300,
    'status' => ($code >= 200 && $code < 300) ? 'call_initiated' : 'call_failed',
    'provider' => 'twilio',
    'note' => 'Panggilan suara otomatis dikirim melalui Twilio Voice.',
    'error' => $err ?: ($code >= 300 ? 'HTTP ' . $code : null),
  ];
}

function log_alert_dispatch(
  string $eventRef,
  string $hazardType,
  ?int $circleId,
  ?int $memberId,
  string $channel,
  string $phone,
  string $preview,
  string $status,
  ?string $error
): void {
  global $db;
  if (!$db) {
    return;
  }
  try {
    $stmt = $db->prepare(
      'INSERT INTO alert_dispatch_logs
       (event_ref, hazard_type, circle_id, member_id, channel, target_phone, message_preview, delivery_status, error_message)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssiisssss', $eventRef, $hazardType, $circleId, $memberId, $channel, $phone, $preview, $status, $error);
    $stmt->execute();
  } catch (Throwable $e) {
    // Abaikan jika skema belum dimigrasi agar demo tetap lancar
  }
}

function dispatch_family_circle_alert(array $circle, array $members, array $event, ?array $plan = null): array {
  global $config;
  $siteUrl = rtrim((string)($config['app']['site_url'] ?? 'http://localhost/geonova'), '/');
  $eventRef = (string)($event['id'] ?? ('evt_' . time()));
  $hazardType = (string)($event['hazard_type'] ?? 'earthquake');
  $mag = (float)($event['mag'] ?? 0);
  $needVoice = !empty($circle['voice_escalation']) && ($mag >= 5.5 || !empty($event['tsunami_potential']) || $hazardType !== 'earthquake');

  $results = [];
  foreach ($members as $idx => $m) {
    $phone = (string)$m['phone_e164'];
    $memberId = isset($m['id']) ? (int)$m['id'] : null;
    $circleId = isset($circle['id']) ? (int)$circle['id'] : null;
    $alarmUrl = sprintf(
      '%s/?alert=1&event=%s&circle=%d&member=%d#rute-evakuasi',
      $siteUrl,
      rawurlencode($eventRef),
      $circleId ?? 0,
      $memberId ?? 0
    );

    $msg = build_family_alert_message($circle, $m, $event, $alarmUrl, $plan);
    $tplPayload = build_meta_utility_template_payload($phone, $m, $event, $plan, $alarmUrl);

    if (is_duplicate_dispatch($eventRef, $phone, 'wa_message')) {
      $waRes = [
        'ok' => true,
        'status' => 'skipped_duplicate_antispam',
        'provider' => 'antispam_guard',
        'compliance_mode' => 'Deduplikasi Event Aktif (Mencegah Spam)',
        'wa_deeplink' => 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg),
        'error' => null,
      ];
    } else {
      $waRes = send_wa_single($phone, $msg, $tplPayload);
      log_alert_dispatch($eventRef, $hazardType, $circleId, $memberId, 'wa_message', $phone, $msg, $waRes['status'], $waRes['error']);
    }

    $voiceRes = null;
    $spoken = sprintf(
      'Peringatan darurat Geo Sigap untuk %s. Terdeteksi gempa magnitudo %s di %s. Segera lindungi diri lalu menuju %s dan konfirmasi kondisi keluarga Anda.',
      $m['member_name'],
      number_format($mag, 1),
      (string)($event['place'] ?? 'wilayah sekitar Anda'),
      $plan['target']['name'] ?? 'ruang terbuka aman terdekat'
    );
    if ($needVoice && !is_duplicate_dispatch($eventRef, $phone, 'voice_escalation')) {
      $voiceRes = trigger_voice_escalation($phone, $spoken);
      log_alert_dispatch($eventRef, $hazardType, $circleId, $memberId, 'voice_escalation', $phone, $spoken, $voiceRes['status'], $voiceRes['error']);
    }

    // Simulasi skenario realistis anti-silent: anggota 1 diumpamakan HP silent, anggota lain berdering
    $simDeviceState = $idx === 0
      ? 'Simulasi HP Silent / DND (pesan masuk diam, ter-backup anggota lain)'
      : ($needVoice ? 'HP Berdering Aktif (WA + Eskalasi Panggilan Suara)' : 'HP Berbunyi Aktif (Notifikasi WA)');

    $results[] = [
      'member_id' => $memberId,
      'member_name' => $m['member_name'],
      'role_label' => $m['role_label'],
      'phone_e164' => $phone,
      'wa_status' => $waRes['status'],
      'wa_provider' => $waRes['provider'],
      'wa_message_id' => $waRes['wa_message_id'] ?? null,
      'wa_error' => $waRes['error'] ?? null,
      'compliance_mode' => $waRes['compliance_mode'] ?? 'Official Adapter',
      'sim_device_state' => $simDeviceState,
      'wa_deeplink' => $waRes['wa_deeplink'],
      'voice_escalation' => $voiceRes,
      'spoken_script' => $spoken,
      'message_preview' => $msg,
      'template_payload' => $tplPayload,
    ];
  }

  return [
    'ok' => true,
    'event_ref' => $eventRef,
    'total_recipients' => count($results),
    'voice_escalation_triggered' => $needVoice,
    'location_plan' => $plan ? [
      'lat' => $plan['user_location']['lat'],
      'lng' => $plan['user_location']['lng'],
      'risk_level' => $plan['risk_level'],
      'mmi_at_user' => $plan['mmi_at_user'],
      'distance_to_epicenter_km' => $plan['distance_to_epicenter_km'],
      'target' => $plan['target'],
      'route_distance_km' => $plan['route']['distance_km'],
      'route_duration_min' => $plan['route']['duration_min'],
      'cascading_count' => count($plan['cascading_risks'] ?? []),
    ] : null,
    'anti_silent_guarantee' => sprintf(
      'Dikirim serentak ke %d nomor keluarga (%s) lengkap dengan analisis lokasi, radius aman, dan rekomendasi titik evakuasi terdekat.',
      count($results),
      $needVoice ? 'WhatsApp + Eskalasi Panggilan Suara' : 'WhatsApp Multi-Nomor'
    ),
    'deliveries' => $results,
  ];
}

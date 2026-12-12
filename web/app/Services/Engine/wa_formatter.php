<?php
declare(strict_types=1);

// Mesin pembentuk teks WhatsApp & Email plain-text end-user berbasis 4 Zona Jarak PVMBG:
// - Zona 1 (<=10 km / KRB): Opsi 1B ("PERINGATAN DARURAT" utk Lv4, rinci end-user, SAR aktif)
// - Zona 2 (10-50 km): Opsi 2B ("PERINGATAN ZONA (10-50 KM)", tanpa mengungsi, antisipasi abu & lahar)
// - Zona 3 (50-150 km): Opsi 3B ("PEMBARUAN REGIONAL PVMBG (RADIUS 50-150 KM)")
// - Zona 4 (>150 km): Opsi 4A ("KABAR GEOLOGI · POSISI ANDA AMAN", gaya berita cek kerabat)

function wa_time_greeting(): string {
  $h = (int)date('G');
  if ($h < 11) return 'Selamat pagi';
  if ($h < 15) return 'Selamat siang';
  if ($h < 18) return 'Selamat sore';
  return 'Selamat malam';
}

function wa_pick_variant(array $options, ?int $variantIdx = null): string {
  if (empty($options)) return '';
  if ($variantIdx !== null && $variantIdx >= 0) {
    return $options[$variantIdx % count($options)];
  }
  $seed = (int)date('z') + (int)date('H') + (int)date('i') + random_int(0, 99);
  return $options[$seed % count($options)];
}

function classify_volcano_distance_zone(float $distKm): string {
  if ($distKm <= 10.0) return 'zona_1_dekat';
  if ($distKm <= 50.0) return 'zona_2_penyangga';
  if ($distKm <= 150.0) return 'zona_3_regional';
  return 'zona_4_jauh';
}

// Konversi pesan WA menjadi teks email biasa (plain text, isi sama persis tanpa simbol markdown WA)
function wa_to_plain_email(string $waText): string {
  $clean = str_replace(['*', '_', '`'], '', $waText);
  return trim($clean);
}

function wa_opening_text(string $mode, string $region, string $eventTitle = '', float $distKm = 0.0, ?int $variantIdx = null): string {
  $g = wa_time_greeting();
  $dStr = number_format($distKm, 1, ',', '.');

  if ($mode === 'normal_near') {
    return wa_pick_variant([
      "{$g}, warga *{$region}*. Kabar baik hari ini — aktivitas gunung api di sekitar wilayah Anda terpantau *STABIL & NORMAL*.",
      "{$g}! Pembaruan rutin untuk *{$region}*: gunung api dalam jangkauan 150 km hari ini terpantau *aman dan terkendali*.",
      "Salam hangat untuk keluarga di *{$region}*. Situasi geologi sekitar hari ini *stabil*, silakan beraktivitas dengan tenang.",
      "Info ketenangan harian untuk *{$region}*: belum ada peningkatan ancaman signifikan di sekitar wilayah Anda hari ini.",
      "{$g}, laporan pemantauan resmi PVMBG menunjukkan kondisi sekitar *{$region}* berada dalam status *normal dan tenang*.",
    ], $variantIdx);
  }

  if ($mode === 'normal_far') {
    return wa_pick_variant([
      "{$g}, warga *{$region}*. Tidak ada gunung api aktif dalam radius 150 km dari tempat tinggal Anda — wilayah Anda berada di *ZONA AMAN*.",
      "{$g}! Tempat tinggal Anda di *{$region}* berada *jauh dari gunung api aktif* (>150 km), sehingga kondisi sekitar sangat stabil.",
      "Salam tenang untuk *{$region}*: tidak terdapat gunung api aktif dalam 150 km dari Anda. Berikut gunung terdekat sebagai referensi.",
      "Pembaruan harian *{$region}*: wilayah Anda jauh dari gunung api aktif. Aktivitas harian dapat berjalan normal dengan tenang.",
    ], $variantIdx);
  }

  return "Pembaruan resmi PVMBG untuk *{$region}* terkait *{$eventTitle}* (`{$dStr} km`).";
}

function send_fonnte_direct(string $phoneE164, string $message): array {
  global $config;
  $vault = function_exists('vault_load') ? vault_load() : [];
  $token = trim((string)($vault['fonnte_token'] ?? ($config['whatsapp']['api_token'] ?? '')));
  if ($token === '') {
    return ['ok' => true, 'status' => 'simulated_wa', 'error' => null];
  }
  $res = http_request_json('https://api.fonnte.com/send', 'POST', [
    'Authorization: ' . $token,
    'Content-Type: application/x-www-form-urlencoded',
  ], http_build_query(['target' => $phoneE164, 'message' => $message, 'countryCode' => '62']), 12);
  $ok = !empty($res['ok']) && !empty($res['data']['status']);
  $err = $ok ? null : (function_exists('vault_redact') ? vault_redact((string)($res['data']['reason'] ?? $res['error'] ?? 'Gagal kirim Fonnte')) : 'Gagal kirim Fonnte');
  return [
    'ok' => $ok,
    'status' => $ok ? 'sent_live_fonnte' : 'failed_fonnte',
    'error' => $err,
  ];
}

function format_wa_normal_daily(string $region, int $radiusKm, array $shownVols, bool $isFarZone, ?array $citizenOrZone, string $baseUrl = ''): string {
  $ts = date('d M Y, H:i') . ' WIB';
  $opening = wa_opening_text($isFarZone ? 'normal_far' : 'normal_near', $region);
  $lines = [
    "🟢 *INFO HARIAN PVMBG · LEVEL I (NORMAL)*",
    "━━━━━━━━━━━━━━━",
    $opening,
    "",
  ];
  if ($isFarZone) {
    $lines[] = "*Gunung Api Terdekat (Di Luar Radius {$radiusKm} km — Posisi Anda Aman):*";
  } else {
    $lines[] = "*Gunung Api di Sekitar Wilayah Anda (Radius {$radiusKm} km):*";
  }
  foreach ($shownVols as $v) {
    $lvl = (int)($v['level_num'] ?? 1);
    $dot = $lvl >= 4 ? '🔴' : ($lvl === 3 ? '🟠' : ($lvl === 2 ? '🟡' : '🟢'));
    $stTxt = $lvl >= 4 ? 'Awas' : ($lvl === 3 ? 'Siaga' : ($lvl === 2 ? 'Waspada' : 'Normal'));
    $dFmt = number_format((float)($v['distance_km'] ?? 0), 1, ',', '.');
    $lines[] = "{$dot} *{$v['name']}* ({$v['region']}) · `{$dFmt} km` — _{$stTxt}_";
  }
  $lines[] = "━━━━━━━━━━━━━━━";
  $lines[] = "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi · {$ts}";
  return implode("\n", $lines);
}

// Pembentuk teks end-user bersih berdasarkan kombinasi Level (1-4) x Zona Jarak (1-4)
function format_wa_by_level_and_zone(
  int $level,
  string $zoneTier,
  string $volcanoName,
  string $region,
  float $distKm,
  ?array $citizenOrZone,
  array $affectedZones,
  string $baseUrl = ''
): array {
  $ts = date('d M Y, H:i') . ' WIB';
  $dFmt = number_format($distKm, 1, ',', '.');
  $posko = (string)($citizenOrZone['titik_kumpul_resmi'] ?? 'Titik Kumpul Resmi Kecamatan');
  $poskoLat = (float)($citizenOrZone['titik_kumpul_lat'] ?? $citizenOrZone['latitude'] ?? 0);
  $poskoLng = (float)($citizenOrZone['titik_kumpul_lng'] ?? $citizenOrZone['longitude'] ?? 0);
  $mapsLink = "https://www.google.com/maps/dir/?api=1&destination={$poskoLat},{$poskoLng}";

  $kecNames = [];
  foreach (array_slice($affectedZones, 0, 3) as $z) {
    $kecNames[] = "Kec. {$z['kecamatan']}";
  }
  $kecInline = !empty($kecNames) ? implode(', ', $kecNames) : "sekitar lereng {$volcanoName}";

  // LEVEL II — WASPADA (Fokus HANYA Zona 1 <=10 km)
  if ($level === 2) {
    if ($zoneTier === 'zona_1_dekat') {
      $text = implode("\n", [
        "🟡 *PERINGATAN WASPADA · LEVEL II*",
        "━━━━━━━━━━━━━━━",
        "🌋 *Gunung Api:* {$volcanoName} (Jarak `{$dFmt} km` dari tempat Anda)",
        "📍 *Wilayah Anda:* {$region}",
        "🕒 *Waktu:* {$ts}",
        "",
        "*Kondisi Saat Ini:* Aktivitas {$volcanoName} mulai meningkat, namun masih terbatas di sekitar kawah. Anda *belum perlu mengungsi*, tetap tenang dan tingkatkan kewaspadaan.",
        "",
        "*Langkah Kesiapsiagaan untuk Anda & Keluarga:*",
        "• Hindari beraktivitas, berkebun, atau mendekati area kawah dalam radius 3–5 km.",
        "• Siapkan masker N95/medis dan kacamata di rumah untuk berjaga bila terjadi hujan abu tipis.",
        "• Pastikan dokumen penting (KTP, KK) dan obat rutin mudah dijangkau.",
        "• Ikuti informasi resmi PVMBG dan jangan terpancing kabar yang belum jelas sumbernya.",
        "━━━━━━━━━━━━━━━",
        "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
      ]);
      return [
        'should_notify' => true,
        'should_alarm' => true,
        'alarm_level' => 2,
        'sar_tracking_active' => false,
        'mode' => 'waspada_zona_1',
        'badge' => 'PERINGATAN WASPADA (≤10 KM)',
        'headline' => "Peningkatan Aktivitas Awal {$volcanoName} — Belum Perlu Mengungsi",
        'wa' => $text,
        'email_plain' => wa_to_plain_email($text),
        'subject' => "[GEO-SIGAP AI] Peringatan Waspada {$volcanoName} — {$region}",
      ];
    }

    $safeText = implode("\n", [
      "🟢 *INFO KONDISI WILAYAH*",
      "━━━━━━━━━━━━━━━",
      "🌋 *Gunung Api:* {$volcanoName} — *Level II (Waspada)*",
      "📍 *Jarak dari Anda:* `{$dFmt} km`",
      "",
      "Aktivitas {$volcanoName} masih terbatas di sekitar kawah (radius ≤10 km). Silakan beraktivitas seperti biasa dengan tenang.",
      "━━━━━━━━━━━━━━━",
      "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
    ]);
    return [
      'should_notify' => false,
      'should_alarm' => false,
      'alarm_level' => 0,
      'sar_tracking_active' => false,
      'mode' => 'waspada_outside_10km_safe',
      'badge' => 'DI LUAR RADIUS WASPADA (10 KM)',
      'headline' => "Kondisi Sekitar {$region} Tetap Aman ({$dFmt} km)",
      'wa' => $safeText,
      'email_plain' => wa_to_plain_email($safeText),
      'subject' => "[GEO-SIGAP AI] Info Kondisi Wilayah — {$volcanoName} Level II",
    ];
  }

  // LEVEL III — SIAGA (Fokus Zona 1 <=10 km & Zona 2 10-50 km; >50 km = Aman)
  if ($level === 3) {
    if ($zoneTier === 'zona_1_dekat') {
      $text = implode("\n", [
        "🟠 *PERINGATAN SIAGA · LEVEL III*",
        "━━━━━━━━━━━━━━━",
        "🌋 *Gunung Api:* {$volcanoName} (Jarak `{$dFmt} km` — Area Terdampak Langsung)",
        "📍 *Wilayah Anda:* {$region}",
        "🕒 *Waktu:* {$ts}",
        "",
        "*Kondisi Saat Ini:* Peningkatan aktivitas {$volcanoName} semakin nyata dan berpotensi mengancam permukiman di sekitar puncak. Segera lakukan persiapan dan evakuasi dini secara tertib.",
        "",
        "*Arahan Keselamatan untuk Anda & Keluarga:*",
        "1. Kumpulkan dokumen penting (KTP, KK, akta, ijazah) dan barang berharga di satu tas yang sama di dekat pintu agar mudah langsung dibawa sewaktu-waktu.",
        "2. Siapkan perlengkapan darurat 72 jam: masker N95/medis, kacamata pelindung abu, obat rutin, air minum, pakaian ganti, senter, dan powerbank penuh.",
        "3. Pastikan kendaraan terisi bahan bakar cukup dan sepakati rute menuju Posko Resmi: *{$posko}* bersama seluruh anggota keluarga.",
        "4. Dahulukan persiapan evakuasi lebih awal bagi lansia, balita, ibu hamil, dan anggota keluarga yang sakit.",
        "5. Jauhi lembah sungai berhulu puncak saat hujan (potensi lahar dingin) dan ikuti arahan petugas BPBD setempat.",
        "",
        "⛺ *Titik Kumpul Kecamatan:* {$posko}",
        "🧭 *Petunjuk Arah Posko:* {$mapsLink}",
        "━━━━━━━━━━━━━━━",
        "Hotline Darurat: `115 SAR · 117 BNPB · 119 Medis`",
      ]);
      return [
        'should_notify' => true,
        'should_alarm' => true,
        'alarm_level' => 3,
        'sar_tracking_active' => true,
        'mode' => 'siaga_zona_1',
        'badge' => 'PERINGATAN SIAGA · ZONA TERDAMPAK (≤10 KM)',
        'headline' => "Peningkatan Aktivitas Nyata {$volcanoName} — Evakuasi Dini Kelompok Rentan",
        'wa' => $text,
        'email_plain' => wa_to_plain_email($text),
        'subject' => "[GEO-SIGAP AI] PERINGATAN SIAGA {$volcanoName} — {$region}",
      ];
    }

    if ($zoneTier === 'zona_2_penyangga') {
      $text = implode("\n", [
        "🟡 *PERINGATAN ZONA (10–50 KM)*",
        "━━━━━━━━━━━━━━━",
        "🌋 *Gunung Api:* {$volcanoName} · Status *Level III (Siaga)*",
        "📍 *Jarak Tempat Anda:* `{$dFmt} km` (Di luar zona evakuasi wajib)",
        "🕒 *Waktu:* {$ts}",
        "",
        "*Keterangan untuk Anda:* Tempat tinggal Anda berada di luar zona bahaya langsung sehingga *tidak perlu mengungsi*. Namun mohon bersiap menghadapi kemungkinan hujan abu vulkanik dan peningkatan aliran lahar dingin di sungai berhulu puncak.",
        "",
        "*Langkah Antisipasi di Rumah:*",
        "• Sediakan masker N95/medis dan kacamata pelindung untuk setiap anggota keluarga.",
        "• Tutup rapat bak penampungan air, sumur terbuka, serta jendela bila abu mulai turun.",
        "• Hindari beraktivitas, menambang, atau melintas di bantaran sungai yang berhulu di {$volcanoName}, terutama saat turun hujan.",
        "• Tunda perjalanan menuju kawasan lereng atau wisata di sekitar gunung.",
        "━━━━━━━━━━━━━━━",
        "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
      ]);
      return [
        'should_notify' => true,
        'should_alarm' => true,
        'alarm_level' => 2,
        'sar_tracking_active' => false,
        'mode' => 'siaga_zona_2',
        'badge' => 'PERINGATAN ZONA (10–50 KM)',
        'headline' => "Antisipasi Abu & Lahar {$volcanoName} — Wilayah Anda Tidak Perlu Mengungsi",
        'wa' => $text,
        'email_plain' => wa_to_plain_email($text),
        'subject' => "[GEO-SIGAP AI] Peringatan Zona (10-50 km) {$volcanoName} — {$region}",
      ];
    }

    if ($zoneTier === 'zona_3_regional') {
      $text = implode("\n", [
        "🔵 *PEMBARUAN REGIONAL PVMBG (RADIUS 50–150 KM)*",
        "━━━━━━━━━━━━━━━",
        "🌋 *Aktivitas:* {$volcanoName} — *Level III (Siaga)*",
        "📍 *Jarak Wilayah Anda:* `{$dFmt} km` (*Aman / Tanpa Evakuasi*)",
        "",
        "*Keterangan untuk Anda:* Wilayah Anda *aman* dan tidak terdampak langsung oleh aktivitas {$volcanoName}. Anda dapat beraktivitas normal; hindari perjalanan mendekati lereng gunung.",
        "",
        "*Area Terdampak Langsung (≤10 km):*",
        $kecInline . ".",
        "━━━━━━━━━━━━━━━",
        "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
      ]);
      return [
        'should_notify' => true,
        'should_alarm' => false,
        'alarm_level' => 0,
        'sar_tracking_active' => false,
        'mode' => 'siaga_zona_3_safe',
        'badge' => 'PEMBARUAN REGIONAL (50–150 KM)',
        'headline' => "Pembaruan Regional {$volcanoName} Siaga ({$dFmt} km)",
        'wa' => $text,
        'email_plain' => wa_to_plain_email($text),
        'subject' => "[GEO-SIGAP AI] Pembaruan Regional: {$volcanoName} Level III",
      ];
    }

    $poskoList = [];
    foreach (array_slice($affectedZones, 0, 3) as $z) {
      $poskoList[] = "• Kec. {$z['kecamatan']} (Posko: {$z['titik_kumpul_resmi']})";
    }
    $poskoBlock = !empty($poskoList) ? "\n" . implode("\n", $poskoList) : "\n• Wilayah sekitar lereng {$volcanoName}";
    $text = implode("\n", [
      "📰 *KABAR GEOLOGI · POSISI ANDA AMAN*",
      "*{$volcanoName}* berstatus *Level III (Siaga)* (jarak {$dFmt} km dari lokasi Anda).",
      "",
      "Info ini dikirim sekadar kabar terkini barangkali ada keluarga atau kerabat Anda di sekitar:{$poskoBlock}",
      "",
      "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
    ]);
    return [
      'should_notify' => true,
      'should_alarm' => false,
      'alarm_level' => 0,
      'sar_tracking_active' => false,
      'mode' => 'siaga_zona_4_news',
      'badge' => 'KABAR GEOLOGI (>150 KM)',
      'headline' => "Kabar Terkini {$volcanoName} Siaga ({$dFmt} km)",
      'wa' => $text,
      'email_plain' => wa_to_plain_email($text),
      'subject' => "[GEO-SIGAP AI] Kabar Geologi: {$volcanoName} Level III",
    ];
  }

  // LEVEL IV — AWAS (4 Zona Jarak Penuh: Opsi 1B, 2B, 3B, 4A)
  if ($zoneTier === 'zona_1_dekat') {
    $text = implode("\n", [
      "🔴 *PERINGATAN DARURAT · LEVEL IV (AWAS)*",
      "━━━━━━━━━━━━━━━",
      "🌋 *Gunung Api:* {$volcanoName} (Jarak `{$dFmt} km` — Zona Bahaya KRB)",
      "📍 *Wilayah Anda:* {$region}",
      "🕒 *Waktu:* {$ts}",
      "",
      "*Kondisi Darurat:* Erupsi utama sedang berlangsung atau berpotensi besar terjadi dalam waktu dekat dan mengancam permukiman di sekitar kawah.",
      "",
      "*Instruksi Evakuasi Segera untuk Anda & Keluarga:*",
      "1. *Segera evakuasi sekarang* keluar dari zona merah (≤10 km) menuju titik aman: *{$posko}*.",
      "2. *Utamakan keselamatan nyawa* — jangan kembali ke dalam rumah untuk mengambil barang berat; bawa cukup KTP/KK, obat rutin, masker, dan ponsel.",
      "3. *Bantu segera* lansia, anak-anak, ibu hamil, dan tetangga sekitar yang kesulitan bergerak agar ikut mengungsi.",
      "4. *Lindungi napas & mata* dengan masker N95 atau kain basah serta kacamata; jauhi lembah dan alur sungai yang berhulu di puncak (jalur awan panas & lahar).",
      "5. Setelah tiba di tempat aman — atau bila Anda/warga sekitar terjebak — *segera kirim konfirmasi* kondisi agar keluarga dan Tim SAR mengetahui lokasi Anda.",
      "",
      "⛺ *Posko Resmi Kecamatan:* {$posko}",
      "🧭 *Rute Evakuasi Tercepat:* {$mapsLink}",
      "━━━━━━━━━━━━━━━",
      "Hotline Darurat: `115 SAR · 117 BNPB · 119 Medis`",
    ]);
    return [
      'should_notify' => true,
      'should_alarm' => true,
      'alarm_level' => 4,
      'sar_tracking_active' => true,
      'mode' => 'awas_zona_1',
      'badge' => 'PERINGATAN DARURAT · LEVEL IV AWAS (≤10 KM)',
      'headline' => "EVAKUASI SEGERA — {$volcanoName} Level IV (Awas) Mengancam Zona Merah",
      'wa' => $text,
      'email_plain' => wa_to_plain_email($text),
      'subject' => "[GEO-SIGAP AI] PERINGATAN DARURAT {$volcanoName} — {$region}",
    ];
  }

  if ($zoneTier === 'zona_2_penyangga') {
    $text = implode("\n", [
      "🟡 *PERINGATAN ZONA (10–50 KM)*",
      "━━━━━━━━━━━━━━━",
      "🌋 *Gunung Api:* {$volcanoName} · Status *Level IV (Awas)*",
      "📍 *Jarak Tempat Anda:* `{$dFmt} km` (Di luar zona evakuasi wajib)",
      "🕒 *Waktu:* {$ts}",
      "",
      "*Keterangan untuk Anda:* Lokasi Anda aman dari awan panas langsung dan *tidak perlu mengungsi*. Namun waspadai potensi hujan abu vulkanik tebal, bau belerang, serta banjir lahar dingin di sepanjang aliran sungai yang berhulu di puncak.",
      "",
      "*Rekomendasi Keselamatan untuk Anda & Keluarga:*",
      "• Tetap berada di dalam rumah bila hujan abu turun; tutup rapat pintu, jendela, dan ventilasi.",
      "• Wajib gunakan masker N95/medis, kacamata pelindung, dan baju lengan panjang saat keluar rumah.",
      "• Tutup sumber air bersih/tandon dan bersihkan atap rumah secara hati-hati bila tumpukan abu menebal.",
      "• Jauhi seluruh bantaran dan jembatan sungai yang berhulu di {$volcanoName}, khususnya saat hujan.",
      "━━━━━━━━━━━━━━━",
      "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
    ]);
    return [
      'should_notify' => true,
      'should_alarm' => true,
      'alarm_level' => 2,
      'sar_tracking_active' => false,
      'mode' => 'awas_zona_2',
      'badge' => 'PERINGATAN ZONA (10–50 KM)',
      'headline' => "Antisipasi Hujan Abu & Lahar {$volcanoName} — Anda Tidak Perlu Mengungsi",
      'wa' => $text,
      'email_plain' => wa_to_plain_email($text),
      'subject' => "[GEO-SIGAP AI] Peringatan Zona (10-50 km) {$volcanoName} — {$region}",
    ];
  }

  if ($zoneTier === 'zona_3_regional') {
    $text = implode("\n", [
      "🔵 *PEMBARUAN REGIONAL PVMBG (RADIUS 50–150 KM)*",
      "━━━━━━━━━━━━━━━",
      "🌋 *Aktivitas:* {$volcanoName} — *Level IV (Awas)*",
      "📍 *Jarak Wilayah Anda:* `{$dFmt} km` (*Aman / Tanpa Evakuasi*)",
      "",
      "*Dampak Potensial untuk Anda:* Tidak berdampak langsung pada permukiman Anda dan *tidak perlu mengungsi*. Tetap pantau kemungkinan sebaran abu tipis sesuai arah angin, cek jadwal penerbangan lokal bila bepergian, dan tunda perjalanan menuju arah lereng {$volcanoName}.",
      "",
      "*Area Terdampak Langsung (≤10 km):*",
      $kecInline . ".",
      "━━━━━━━━━━━━━━━",
      "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
    ]);
    return [
      'should_notify' => true,
      'should_alarm' => false,
      'alarm_level' => 0,
      'sar_tracking_active' => false,
      'mode' => 'awas_zona_3',
      'badge' => 'PEMBARUAN REGIONAL PVMBG (50–150 KM)',
      'headline' => "Pembaruan Regional {$volcanoName} ({$dFmt} km)",
      'wa' => $text,
      'email_plain' => wa_to_plain_email($text),
      'subject' => "[GEO-SIGAP AI] Pembaruan Regional (50-150 km): {$volcanoName} Level IV",
    ];
  }

  // Zona 4 (>150 km) — Opsi 4A Ringkas Gaya Berita
  $poskoList = [];
  foreach (array_slice($affectedZones, 0, 3) as $z) {
    $poskoList[] = "• Kec. {$z['kecamatan']} (Posko: {$z['titik_kumpul_resmi']})";
  }
  $poskoBlock = !empty($poskoList) ? "\n" . implode("\n", $poskoList) : "\n• Wilayah sekitar lereng {$volcanoName}";
  $text = implode("\n", [
    "📰 *KABAR GEOLOGI · POSISI ANDA AMAN*",
    "*{$volcanoName}* naik ke status *Level IV (Awas)* (jarak {$dFmt} km dari lokasi Anda).",
    "",
    "Info ini dikirim sekadar kabar terkini barangkali ada keluarga atau kerabat Anda di sekitar:{$poskoBlock}",
    "",
    "Sumber Resmi: MAGMA Indonesia — PVMBG Badan Geologi",
  ]);
  return [
    'should_notify' => true,
    'should_alarm' => false,
    'alarm_level' => 0,
    'sar_tracking_active' => false,
    'mode' => 'awas_zona_4',
    'badge' => 'KABAR GEOLOGI (>150 KM)',
    'headline' => "Kabar Terkini {$volcanoName} ({$dFmt} km)",
    'wa' => $text,
    'email_plain' => wa_to_plain_email($text),
    'subject' => "[GEO-SIGAP AI] Kabar Geologi: {$volcanoName} Level IV",
  ];
}

// Wrapper kompatibilitas
function format_wa_level_alert(int $level, string $eventTitle, string $region, float $distKm, ?array $citizenOrZone, string $baseUrl = ''): string {
  $volName = trim((string)explode('—', $eventTitle)[0]);
  $tier = classify_volcano_distance_zone($distKm);
  $built = format_wa_by_level_and_zone($level, $tier, $volName !== '' ? $volName : $eventTitle, $region, $distKm, $citizenOrZone, [], $baseUrl);
  return $built['wa'];
}

function format_wa_distant_news(int $level, string $eventTitle, string $region, float $distKm, int $radiusKm, array $affectedZones, string $baseUrl = ''): string {
  $volName = trim((string)explode('—', $eventTitle)[0]);
  $tier = $distKm <= 150.0 ? 'zona_3_regional' : 'zona_4_jauh';
  $built = format_wa_by_level_and_zone($level, $tier, $volName !== '' ? $volName : $eventTitle, $region, $distKm, null, $affectedZones, $baseUrl);
  return $built['wa'];
}

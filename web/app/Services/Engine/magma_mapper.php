<?php
declare(strict_types=1);

// Normalizer schema untuk respons API resmi MAGMA ESDM.
// Saat dokumentasi resmi tersedia di briefing lomba, sesuaikan mapping field di file ini saja.

function magma_direction_to_bearing(string $direction): ?float {
  $d = strtolower(trim($direction));
  $map = [
    'utara' => 0.0, 'north' => 0.0, 'n' => 0.0, 'u' => 0.0,
    'timur laut' => 45.0, 'northeast' => 45.0, 'ne' => 45.0, 'tl' => 45.0,
    'timur' => 90.0, 'east' => 90.0, 'e' => 90.0, 't' => 90.0,
    'tenggara' => 135.0, 'southeast' => 135.0, 'se' => 135.0, 'tg' => 135.0,
    'selatan' => 180.0, 'south' => 180.0, 's' => 180.0,
    'barat daya' => 225.0, 'southwest' => 225.0, 'sw' => 225.0, 'bd' => 225.0,
    'barat' => 270.0, 'west' => 270.0, 'w' => 270.0, 'b' => 270.0,
    'barat laut' => 315.0, 'northwest' => 315.0, 'nw' => 315.0, 'bl' => 315.0,
  ];
  foreach ($map as $k => $deg) {
    if ($d === $k || str_contains($d, $k)) {
      return $deg;
    }
  }
  return null;
}

function magma_extract_rows(array $raw): array {
  if (isset($raw['data']) && is_array($raw['data'])) {
    return array_is_list($raw['data']) ? $raw['data'] : [$raw['data']];
  }
  if (isset($raw['items']) && is_array($raw['items'])) {
    return $raw['items'];
  }
  if (isset($raw['results']) && is_array($raw['results'])) {
    return $raw['results'];
  }
  return array_is_list($raw) ? $raw : [];
}

function magma_normalize_list(string $type, array $raw): array {
  $rows = magma_extract_rows($raw);
  $out = [];
  foreach ($rows as $i => $row) {
    if (!is_array($row)) {
      continue;
    }
    $item = match ($type) {
      'volcano' => magma_map_volcano($row, $i),
      'earthquake' => magma_map_earthquake($row, $i),
      'tsunami' => magma_map_tsunami($row, $i),
      'ground_movement' => magma_map_ground_movement($row, $i),
      default => null,
    };
    if ($item !== null && is_indonesia_coord((float)$item['lat'], (float)$item['lng'])) {
      $out[] = $item;
    }
  }
  return $out;
}

function magma_pick(array $row, array $keys, $default = null) {
  foreach ($keys as $k) {
    if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== null) {
      return $row[$k];
    }
  }
  return $default;
}

function magma_map_volcano(array $r, int $idx): ?array {
  $lat = (float)magma_pick($r, ['ga_lat_gapi', 'lat', 'latitude', 'ga_lat', 'volcano_lat'], 0);
  $lng = (float)magma_pick($r, ['ga_lon_gapi', 'lng', 'lon', 'longitude', 'ga_lon', 'volcano_lon'], 0);
  if ($lat === 0.0 && $lng === 0.0) {
    return null;
  }
  $levelNum = (int)magma_pick($r, ['ga_status', 'level_num', 'status_level', 'cu_status', 'level'], 1);
  $levelNum = max(1, min(4, $levelNum));
  $prof = pvmbg_level_profile($levelNum);
  $statusLabel = (string)magma_pick($r, ['status', 'level_text', 'activity_level'], $prof['label']);
  $krbRadius = (float)magma_pick($r, ['krb_radius_km', 'danger_radius_km'], match ($levelNum) {
    4 => 8.0,
    3 => 5.0,
    2 => 3.0,
    default => 1.5,
  });
  $sinceDate = is_array($r['since'] ?? null) ? (string)($r['since']['date'] ?? '') : '';
  return [
    'id' => (string)magma_pick($r, ['ga_code', 'id', 'code'], 'vol_' . $idx),
    'type' => 'volcano',
    'name' => 'G. ' . preg_replace('/^(G\.|Gunung)\s*/i', '', trim((string)magma_pick($r, ['ga_nama_gapi', 'name', 'gunung_api', 'volcano_name'], 'Gunung Api'))),
    'region' => trim((string)magma_pick($r, ['ga_prov_gapi', 'region', 'province', 'lokasi'], 'Indonesia')),
    'lat' => $lat,
    'lng' => $lng,
    'level_num' => $levelNum,
    'pvmbg_level' => $levelNum,
    'level_profile' => $prof,
    'status' => $statusLabel,
    'krb_radius_km' => $krbRadius,
    'vona_color' => (string)magma_pick($r, ['vona_color', 'color_code'], !empty($r['has_vona']) ? 'ORANGE' : ($levelNum >= 4 ? 'RED' : ($levelNum === 3 ? 'ORANGE' : ($levelNum === 2 ? 'YELLOW' : 'GREEN')))),
    'ash_direction' => (string)magma_pick($r, ['ash_direction', 'arah_abu', 'movement'], ''),
    'ash_height_m' => (int)magma_pick($r, ['ash_height_m', 'tinggi_kolom_abu'], 0),
    'visual' => (string)magma_pick($r, ['visual', 'visual_observation', 'pengamatan_visual'], $prof['official_description']),
    'seismic' => (string)magma_pick($r, ['seismic', 'seismic_observation', 'kegempaan'], ''),
    'recommendation' => (string)magma_pick($r, ['recommendation', 'rekomendasi'], $prof['solution_summary']),
    'time' => $sinceDate !== '' ? $sinceDate : (string)magma_pick($r, ['time', 'updated_at', 'var_data_date', 'created_at'], date(DATE_ATOM)),
    'source' => 'MAGMA Open API v2 (LIVE)',
  ];
}

function magma_map_earthquake(array $r, int $idx): ?array {
  $lat = (float)magma_pick($r, ['latitude', 'lat', 'lintang'], 0);
  $lng = (float)magma_pick($r, ['longitude', 'lng', 'lon', 'bujur'], 0);
  if ($lat === 0.0 && $lng === 0.0) {
    return null;
  }
  $mag = (float)magma_pick($r, ['magnitude', 'mag', 'magnitudo'], 0);
  $depth = (float)magma_pick($r, ['kedalaman', 'depth', 'depth_km'], 15);
  $tsunamiPotential = (bool)magma_pick($r, ['tsunami_potential', 'potensi_tsunami'], ($mag >= 6.5 && $depth <= 70));
  $rec = strip_tags((string)magma_pick($r, ['rekomendasi', 'recommendation'], 'Waspadai gempa susulan dan ikuti arahan resmi PVMBG/BPBD.'));
  $item = [
    'id' => (string)magma_pick($r, ['id', 'event_id', 'code'], 'eq_' . $idx),
    'type' => 'earthquake',
    'name' => (string)magma_pick($r, ['lokasi', 'judul', 'place', 'name', 'wilayah'], 'Wilayah Indonesia'),
    'region' => (string)magma_pick($r, ['kota_terdekat', 'region', 'province', 'provinsi', 'wilayah'], 'Indonesia'),
    'lat' => $lat,
    'lng' => $lng,
    'mag' => round($mag, 1),
    'depth_km' => round($depth, 1),
    'felt' => (string)magma_pick($r, ['felt', 'dirasakan', 'mmi'], 'Kajian Geologi PVMBG'),
    'tsunami_potential' => $tsunamiPotential,
    'is_offshore' => (bool)magma_pick($r, ['is_offshore', 'laut'], $tsunamiPotential),
    'recommendation' => trim($rec),
    'time' => (string)magma_pick($r, ['local_datetime', 'iso_datetime', 'time', 'datetime', 'date', 'updated_at'], date(DATE_ATOM)),
    'source' => 'MAGMA Open API v2 (LIVE)',
  ];
  $lvl = pvmbg_infer_level_from_hazard($item);
  $item['pvmbg_level'] = $lvl;
  $item['level_profile'] = pvmbg_level_profile($lvl);
  return $item;
}

function magma_map_tsunami(array $r, int $idx): ?array {
  $lat = (float)magma_pick($r, ['lat', 'latitude'], 0);
  $lng = (float)magma_pick($r, ['lng', 'lon', 'longitude'], 0);
  if ($lat === 0.0 && $lng === 0.0) {
    return null;
  }
  return [
    'id' => (string)magma_pick($r, ['id', 'code'], 'tsu_' . $idx),
    'type' => 'tsunami',
    'name' => (string)magma_pick($r, ['name', 'wilayah', 'title'], 'Peringatan Pesisir'),
    'region' => (string)magma_pick($r, ['region', 'province', 'wilayah'], 'Pesisir Indonesia'),
    'lat' => $lat,
    'lng' => $lng,
    'status' => (string)magma_pick($r, ['status', 'level'], 'WASPADA'),
    'est_wave_m' => (float)magma_pick($r, ['est_wave_m', 'wave_height_m'], 0.5),
    'recommendation' => (string)magma_pick($r, ['recommendation', 'rekomendasi'], 'Menjauh dari pantai menuju elevasi tinggi.'),
    'time' => (string)magma_pick($r, ['time', 'updated_at'], date(DATE_ATOM)),
    'source' => 'MAGMA ESDM (LIVE)',
  ];
}

function magma_map_ground_movement(array $r, int $idx): ?array {
  $lat = (float)magma_pick($r, ['latitude', 'lat'], 0);
  $lng = (float)magma_pick($r, ['longitude', 'lng', 'lon'], 0);
  if ($lat === 0.0 && $lng === 0.0) {
    return null;
  }
  $prov = (string)magma_pick($r, ['provinsi', 'province', 'region'], 'Indonesia');
  $kab = (string)magma_pick($r, ['kabupaten_kota', 'kabupaten'], '');
  $item = [
    'id' => (string)magma_pick($r, ['id', 'code'], 'gm_' . $idx),
    'type' => 'ground_movement',
    'name' => (string)magma_pick($r, ['judul', 'name', 'lokasi', 'kecamatan'], 'Zona Gerakan Tanah'),
    'region' => trim($kab !== '' ? ($kab . ', ' . $prov) : $prov),
    'lat' => $lat,
    'lng' => $lng,
    'susceptibility' => (string)magma_pick($r, ['susceptibility', 'kerentanan', 'status'], 'Tinggi'),
    'impact_radius_km' => (float)magma_pick($r, ['impact_radius_km'], 3.5),
    'detail' => trim(strip_tags((string)magma_pick($r, ['deskripsi', 'detail', 'description', 'dampak'], 'Potensi gerakan tanah pada lereng curam saat hujan intensitas tinggi.'))),
    'recommendation' => trim(strip_tags((string)magma_pick($r, ['rekomendasi', 'recommendation'], 'Hindari lereng terjal dan pantau retakan tanah baru.'))),
    'time' => (string)magma_pick($r, ['local_datetime', 'iso_datetime', 'time', 'updated_at'], date(DATE_ATOM)),
    'source' => 'MAGMA Open API v2 (LIVE)',
  ];
  $lvl = pvmbg_infer_level_from_hazard($item);
  $item['pvmbg_level'] = $lvl;
  $item['level_profile'] = pvmbg_level_profile($lvl);
  return $item;
}

function magma_tectonic_plates_and_faults(): array {
  return [
    [
      'id' => 'megathrust_sunda',
      'name' => 'Zona Subduksi Megathrust Selat Sunda – Selatan Jawa',
      'rate_label' => '±6–7 cm/thn',
      'plate_interaction' => 'Lempeng Indo-Australia menunjam ke bawah Lempeng Eurasia',
      'mechanism' => 'Subduksi / Megathrust',
      'affected_regions' => 'Lampung, Banten, Jawa Barat, DIY, Jawa Tengah, Jawa Timur',
      'hazard_potential' => 'Gempa kuat M 6,5–8,7 & potensi tsunami pesisir selatan',
      'monitoring_status' => 'Aktif · ROQ / Seismograf',
      'mitigation_tip' => 'Pahami aturan 20-20-20 di pesisir selatan: guncangan >20 detik → evakuasi ke elevasi >20 m.',
      'coordinates' => [[-5.6, 102.5], [-6.7, 104.8], [-7.9, 107.6], [-8.8, 110.5], [-9.1, 113.5]],
    ],
    [
      'id' => 'sesar_sumatra',
      'name' => 'Zona Sesar Besar Sumatra (Semangko)',
      'rate_label' => '±1–2,5 cm/thn',
      'plate_interaction' => 'Pergerakan geser kanan sepanjang Bukit Barisan akibat subduksi miring',
      'mechanism' => 'Sesar Geser Dangkal',
      'affected_regions' => 'Aceh, Sumut, Sumbar, Bengkulu, Lampung Barat (Liwa – Semangko)',
      'hazard_potential' => 'Gempa dangkal merusak (<20 km) & pemicu longsor lereng curam',
      'monitoring_status' => 'Aktif · ROQ & Gerakan Tanah',
      'mitigation_tip' => 'Perkuat struktur rumah tahan gempa dan hindari membangun tepat di kaki tebing curam.',
      'coordinates' => [[5.2, 95.6], [2.4, 98.4], [-0.4, 100.4], [-3.2, 102.2], [-5.2, 104.3], [-5.8, 105.0]],
    ],
    [
      'id' => 'sesar_jawa_barat_diy',
      'name' => 'Sesar Aktif Darat Jawa (Cimandiri – Lembang – Opak)',
      'rate_label' => '±0,3–0,6 cm/thn',
      'plate_interaction' => 'Akumulasi tegangan kerak darat Jawa akibat dorongan lempeng selatan',
      'mechanism' => 'Sesar Geser / Naik Darat',
      'affected_regions' => 'Sukabumi, Cianjur, Bandung Raya, Bantul, Yogyakarta',
      'hazard_potential' => 'Guncangan lokal intensif (VI–VIII MMI) pada endapan vulkanik lunak',
      'monitoring_status' => 'Aktif · ROQ PVMBG',
      'mitigation_tip' => 'Amankan lemari/perabot berat ke dinding dan kenali lapangan terbuka dalam jarak <300 m.',
      'coordinates' => [[-7.0, 106.5], [-6.82, 107.6], [-7.88, 110.42]],
    ],
    [
      'id' => 'sesar_palu_koro',
      'name' => 'Sesar Aktif Palu-Koro & Matano',
      'rate_label' => '±3–4 cm/thn',
      'plate_interaction' => 'Pertemuan Lempeng Eurasia, Indo-Australia, dan Laut Filipina',
      'mechanism' => 'Sesar Geser Kiri Cepat',
      'affected_regions' => 'Palu, Donggala, Sigi, Sulawesi Tengah & Selatan',
      'hazard_potential' => 'Gempa kerak dangkal, tsunami teluk, dan risiko likuifaksi tanah jenuh air',
      'monitoring_status' => 'Aktif · ROQ & Geologi Teknik',
      'mitigation_tip' => 'Waspadai tanda tanah mencair/ambles; segera menuju tanah keras di dataran lebih tinggi.',
      'coordinates' => [[0.2, 119.7], [-0.85, 119.86], [-2.1, 120.4], [-2.6, 121.3]],
    ],
    [
      'id' => 'busur_banda_papua',
      'name' => 'Busur Subduksi Laut Banda & Sesar Yapen – Sorong',
      'rate_label' => '±7–10 cm/thn',
      'plate_interaction' => 'Tumbukan kompleks Lempeng Indo-Australia, Pasifik, dan Mikro-Banda',
      'mechanism' => 'Subduksi & Sesar Pasifik',
      'affected_regions' => 'Maluku, Ambon, Banda, Sorong, Biak, Jayapura Papua',
      'hazard_potential' => 'Gempa kuat menengah–dalam & potensi tsunami lokal kepulauan',
      'monitoring_status' => 'Aktif · ROQ & Tsunami',
      'mitigation_tip' => 'Kenali bukit evakuasi terdekat di tiap pulau dan siapkan tas siaga tahan air 72 jam.',
      'coordinates' => [[-6.5, 127.0], [-5.2, 130.0], [-2.1, 134.0], [-1.9, 136.5], [-2.5, 140.7]],
    ],
    [
      'id' => 'subduksi_sangihe_halmahera',
      'name' => 'Zona Subduksi Ganda Laut Maluku (Sangihe – Halmahera)',
      'rate_label' => '±5–8 cm/thn',
      'plate_interaction' => 'Lempeng Laut Maluku menunjam ke barat (Sangihe) dan timur (Halmahera)',
      'mechanism' => 'Subduksi Ganda & Busur Vulkanik',
      'affected_regions' => 'Sulawesi Utara (Manado, Sangihe, Ruang) & Maluku Utara (Ternate, Halmahera)',
      'hazard_potential' => 'Gempa subduksi beruntun, erupsi gunung api pulau, & tsunami lokal',
      'monitoring_status' => 'Aktif · VAR / VONA / ROQ',
      'mitigation_tip' => 'Pantau status gunung api pulau & siapkan rencana evakuasi laut/perbukitan bersama BPBD.',
      'coordinates' => [[3.6, 125.5], [1.6, 126.2], [0.5, 127.4], [-0.8, 127.8]],
    ],
  ];
}

// Dataset simulasi representatif seluruh wilayah Indonesia (Sabang sampai Merauke).
// Seluruh item ditandai jelas sebagai SIMULASI DEMO sampai API resmi MAGMA aktif.
function magma_demo_dataset(string $key): array {
  $now = time();
  $all = [
    'earthquake' => [
      [
        'id' => 'demo_eq_selat_sunda',
        'type' => 'earthquake',
        'name' => 'Simulasi · Selat Sunda - Pesisir Lampung & Banten',
        'region' => 'Lampung / Banten',
        'lat' => -5.88,
        'lng' => 105.32,
        'mag' => 6.4,
        'depth_km' => 18.0,
        'felt' => 'Simulasi IV-V MMI Bandar Lampung, Kalianda, Anyer',
        'fault_source' => 'Zona Megathrust Selat Sunda (Subduksi Indo-Australia – Eurasia)',
        'mechanism' => 'Sesar Naik (Thrust / Megathrust)',
        'geology_note' => 'Endapan aluvial pesisir & vulkanik muda berpotensi memperkuat guncangan (amplifikasi).',
        'cap_severity' => 'Severe',
        'tsunami_potential' => true,
        'is_offshore' => true,
        'recommendation' => 'Waspada guncangan kuat & potensi gelombang pesisir. Jika di pantai dan guncangan >20 detik, segera menuju dataran tinggi.',
        'time' => date(DATE_ATOM, $now - 25 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_eq_selatan_jawa',
        'type' => 'earthquake',
        'name' => 'Simulasi · Selatan Yogyakarta - Pacitan',
        'region' => 'DI Yogyakarta / Jawa Timur',
        'lat' => -8.35,
        'lng' => 110.42,
        'mag' => 5.6,
        'depth_km' => 22.0,
        'felt' => 'Simulasi III-IV MMI Bantul, Gunungkidul, Wonogiri',
        'fault_source' => 'Zona Subduksi Selatan Jawa / Segmen Opak',
        'mechanism' => 'Sesar Naik / Intraplate',
        'geology_note' => 'Perbukitan karst & lereng lapuk berpotensi longsoran batuan saat susulan.',
        'cap_severity' => 'Moderate',
        'tsunami_potential' => false,
        'is_offshore' => true,
        'recommendation' => 'Periksa struktur bangunan dan hindari lereng rawan longsor saat gempa susulan.',
        'time' => date(DATE_ATOM, $now - 2 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_eq_aceh_barat',
        'type' => 'earthquake',
        'name' => 'Simulasi · Barat Daya Aceh - Simeulue',
        'region' => 'Aceh',
        'lat' => 3.45,
        'lng' => 96.15,
        'mag' => 5.8,
        'depth_km' => 16.0,
        'felt' => 'Simulasi IV MMI Meulaboh, Tapaktuan',
        'tsunami_potential' => false,
        'is_offshore' => true,
        'recommendation' => 'Tetap siaga di luar bangunan retak dan pantau kanal resmi.',
        'time' => date(DATE_ATOM, $now - 5 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_eq_palu_sulawesi',
        'type' => 'earthquake',
        'name' => 'Simulasi · Sesar Palu-Koro, Sulawesi Tengah',
        'region' => 'Sulawesi Tengah',
        'lat' => -0.78,
        'lng' => 119.86,
        'mag' => 6.1,
        'depth_km' => 11.0,
        'felt' => 'Simulasi V MMI Palu, Donggala, Sigi',
        'fault_source' => 'Sesar Aktif Palu-Koro (±3–4 cm/tahun)',
        'mechanism' => 'Sesar Geser Kiri (Strike-Slip Dangkal)',
        'geology_note' => 'Lembah aluvial jenuh air memiliki potensi likuifaksi saat guncangan kuat.',
        'cap_severity' => 'Severe',
        'tsunami_potential' => true,
        'is_offshore' => false,
        'recommendation' => 'Gempa kerak dangkal. Evakuasi ke lapangan terbuka jauh dari tiang, tebing, dan zona likuifaksi.',
        'time' => date(DATE_ATOM, $now - 9 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_eq_laut_banda',
        'type' => 'earthquake',
        'name' => 'Simulasi · Laut Banda - Maluku Tengah',
        'region' => 'Maluku',
        'lat' => -5.75,
        'lng' => 129.45,
        'mag' => 6.7,
        'depth_km' => 28.0,
        'felt' => 'Simulasi IV-V MMI Ambon, Banda Neira',
        'tsunami_potential' => true,
        'is_offshore' => true,
        'recommendation' => 'Potensi gelombang pesisir lokal; warga pesisir siaga jalur menuju perbukitan.',
        'time' => date(DATE_ATOM, $now - 18 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_eq_jayapura',
        'type' => 'earthquake',
        'name' => 'Simulasi · Wilayah Jayapura - Papua',
        'region' => 'Papua',
        'lat' => -2.53,
        'lng' => 140.68,
        'mag' => 5.1,
        'depth_km' => 14.0,
        'felt' => 'Simulasi IV MMI Kota Jayapura, Sentani',
        'tsunami_potential' => false,
        'is_offshore' => false,
        'recommendation' => 'Waspadai gempa susulan di permukiman berkontur bukit.',
        'time' => date(DATE_ATOM, $now - 36 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
    ],
    'volcano' => [
      [
        'id' => 'demo_vol_krakatau',
        'type' => 'volcano',
        'name' => 'Simulasi · G. Anak Krakatau',
        'region' => 'Lampung (Selat Sunda)',
        'lat' => -6.102,
        'lng' => 105.423,
        'level_num' => 3,
        'status' => 'Level III (Siaga) · DEMO',
        'krb_radius_km' => 5.0,
        'vona_color' => 'ORANGE',
        'ash_direction' => 'Timur Laut',
        'ash_height_m' => 1800,
        'visual' => 'Simulasi pengamatan: kolom abu kelabu mengarah ke Timur Laut.',
        'seismic' => 'Simulasi seismik: gempa embusan & tremor menerus.',
        'recommendation' => 'Masyarakat/nelayan tidak mendekati tubuh gunung dalam radius 5 km.',
        'time' => date(DATE_ATOM, $now - 40 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_vol_merapi',
        'type' => 'volcano',
        'name' => 'Simulasi · G. Merapi',
        'region' => 'DI Yogyakarta / Jawa Tengah',
        'lat' => -7.541,
        'lng' => 110.446,
        'level_num' => 3,
        'status' => 'Level III (Siaga) · DEMO',
        'krb_radius_km' => 7.0,
        'vona_color' => 'ORANGE',
        'ash_direction' => 'Barat Daya',
        'ash_height_m' => 2200,
        'visual' => 'Simulasi guguran lava ke sektor Barat Daya sejauh 1.5 km.',
        'seismic' => 'Simulasi kegempaan guguran dan hybrid meningkat.',
        'recommendation' => 'Waspada potensi awan panas guguran dan lahar hujan pada sungai berhulu Merapi.',
        'time' => date(DATE_ATOM, $now - 55 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_vol_marapi',
        'type' => 'volcano',
        'name' => 'Simulasi · G. Marapi',
        'region' => 'Sumatera Barat',
        'lat' => -0.381,
        'lng' => 100.473,
        'level_num' => 3,
        'status' => 'Level III (Siaga) · DEMO',
        'krb_radius_km' => 4.5,
        'vona_color' => 'YELLOW',
        'ash_direction' => 'Barat Laut',
        'ash_height_m' => 1200,
        'visual' => 'Simulasi asap putih-kelabu tipis-sedang di puncak.',
        'seismic' => 'Simulasi gempa vulkanik dangkal teramati.',
        'recommendation' => 'Waspada lahar dingin pada aliran sungai yang berhulu dari puncak saat hujan.',
        'time' => date(DATE_ATOM, $now - 90 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_vol_lewotobi',
        'type' => 'volcano',
        'name' => 'Simulasi · G. Lewotobi Laki-laki',
        'region' => 'Nusa Tenggara Timur',
        'lat' => -8.542,
        'lng' => 122.775,
        'level_num' => 4,
        'status' => 'Level IV (Awas) · DEMO',
        'krb_radius_km' => 7.0,
        'vona_color' => 'RED',
        'ash_direction' => 'Barat',
        'ash_height_m' => 4500,
        'visual' => 'Simulasi erupsi abu tebal mengarah ke Barat, potensi gangguan penerbangan.',
        'seismic' => 'Simulasi tremor erupsi intensif.',
        'recommendation' => 'Kosongkan radius 7 km dari pusat erupsi dan gunakan masker N95 saat hujan abu.',
        'time' => date(DATE_ATOM, $now - 30 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_vol_agung',
        'type' => 'volcano',
        'name' => 'G. Agung',
        'region' => 'Karangasem, Bali',
        'lat' => -8.342,
        'lng' => 115.508,
        'level_num' => 1,
        'status' => 'Level I (Normal)',
        'krb_radius_km' => 1.5,
        'vona_color' => 'GREEN',
        'ash_direction' => '',
        'ash_height_m' => 0,
        'visual' => 'Aktivitas vulkanik stabil tanpa perubahan signifikan; asap kawah tidak teramati.',
        'seismic' => 'Kegempaan berada pada batas dasar normal.',
        'recommendation' => 'Aktivitas stabil. Masyarakat dan wisatawan dapat beraktivitas dengan tenang.',
        'time' => date(DATE_ATOM, $now - 20 * 60),
        'source' => 'RESILIENT FALLBACK',
      ],
      [
        'id' => 'demo_vol_lokon',
        'type' => 'volcano',
        'name' => 'Simulasi · G. Lokon / Ruang',
        'region' => 'Sulawesi Utara',
        'lat' => 1.358,
        'lng' => 124.792,
        'level_num' => 2,
        'status' => 'Level II (Waspada) · DEMO',
        'krb_radius_km' => 3.0,
        'vona_color' => 'YELLOW',
        'ash_direction' => 'Utara',
        'ash_height_m' => 700,
        'visual' => 'Simulasi asap kawah bertekanan lemah.',
        'seismic' => 'Simulasi gempa vulkanik dangkal sporadis.',
        'recommendation' => 'Tidak beraktivitas di sekitar kawah dalam radius 3 km.',
        'time' => date(DATE_ATOM, $now - 3 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
    ],
    'ground_movement' => [
      [
        'id' => 'demo_gm_lampung_barat',
        'type' => 'ground_movement',
        'name' => 'Simulasi · Zona Lereng Liwa - Tanggamus',
        'region' => 'Lampung',
        'lat' => -5.12,
        'lng' => 104.58,
        'susceptibility' => 'Tinggi',
        'impact_radius_km' => 4.5,
        'detail' => 'Simulasi kerentanan gerakan tanah tinggi pada jalur perbukitan Bukit Barisan saat hujan lebat atau gempa dangkal.',
        'recommendation' => 'Hindari bermukim/parkir di bawah tebing curam; pantau retakan tanah dan saluran air.',
        'time' => date(DATE_ATOM, $now - 3 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_gm_cianjur_bandung',
        'type' => 'ground_movement',
        'name' => 'Simulasi · Zona Lereng Cianjur - Bandung Barat',
        'region' => 'Jawa Barat',
        'lat' => -6.82,
        'lng' => 107.14,
        'susceptibility' => 'Tinggi',
        'impact_radius_km' => 5.0,
        'detail' => 'Simulasi potensi longsor pemicu hujan & guncangan seismik pada batuan vulkanik lapuk.',
        'recommendation' => 'Siapkan rute evakuasi alternatif jika jalur utama melintasi tebing.',
        'time' => date(DATE_ATOM, $now - 4 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_gm_toraja',
        'type' => 'ground_movement',
        'name' => 'Simulasi · Perbukitan Tana Toraja',
        'region' => 'Sulawesi Selatan',
        'lat' => -3.08,
        'lng' => 119.85,
        'susceptibility' => 'Menengah-Tinggi',
        'impact_radius_km' => 4.0,
        'detail' => 'Simulasi lereng terjal rawan rayapan tanah dan longsoran bahan rombakan.',
        'recommendation' => 'Waspada hujan berdurasi >2 jam; segera menjauh bila muncul suara gemuruh atau pohon miring.',
        'time' => date(DATE_ATOM, $now - 7 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_gm_jayawijaya',
        'type' => 'ground_movement',
        'name' => 'Simulasi · Ruas Pegunungan Tengah Papua',
        'region' => 'Papua Pegunungan',
        'lat' => -4.08,
        'lng' => 138.95,
        'susceptibility' => 'Tinggi',
        'impact_radius_km' => 5.0,
        'detail' => 'Simulasi koridor jalan perbukitan dengan potensi guguran batuan pasca gempa/hujan.',
        'recommendation' => 'Gunakan jalur lingkar aman dan koordinasi pos lapangan sebelum melintas.',
        'time' => date(DATE_ATOM, $now - 12 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
    ],
    'tsunami' => [
      [
        'id' => 'demo_tsu_sunda',
        'type' => 'tsunami',
        'name' => 'Simulasi · Zona Pesisir Selat Sunda',
        'region' => 'Lampung Selatan / Banten',
        'lat' => -5.78,
        'lng' => 105.55,
        'status' => 'SIMULASI SIAGA PESISIR',
        'est_wave_m' => 1.2,
        'recommendation' => 'Simulasi jalur evakuasi pesisir menuju bukit/dataran >15m mdpl.',
        'time' => date(DATE_ATOM, $now - 24 * 60),
        'source' => 'SIMULASI DEMO',
      ],
      [
        'id' => 'demo_tsu_banda',
        'type' => 'tsunami',
        'name' => 'Simulasi · Pesisir Laut Banda',
        'region' => 'Maluku',
        'lat' => -4.52,
        'lng' => 129.89,
        'status' => 'SIMULASI WASPADA PESISIR',
        'est_wave_m' => 0.8,
        'recommendation' => 'Jauhi bibir pantai dan muara sungai hingga pernyataan resmi berakhir.',
        'time' => date(DATE_ATOM, $now - 17 * 3600),
        'source' => 'SIMULASI DEMO',
      ],
    ],
  ];

  return $all[$key] ?? [];
}

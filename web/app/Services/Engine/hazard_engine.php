<?php
declare(strict_types=1);

require_once __DIR__ . '/magma_client.php';
require_once __DIR__ . '/population_data.php';

// Mesin analisis jarak aman gempa, radius dampak MMI, risiko berantai (cascading),
// paparan fasilitas vital OSM, dan perutean evakuasi multi-faktor untuk seluruh Indonesia.

function estimate_mmi(float $mag, float $epicenterDistKm, float $depthKm): float {
  $hypo = sqrt(max(1.0, $epicenterDistKm ** 2 + max(5.0, $depthKm) ** 2));
  $mmi = 1.5 * $mag - 3.5 * log10($hypo) + 3.0;
  return round(max(1.0, min(10.0, $mmi)), 1);
}

function radius_for_target_mmi(float $mag, float $depthKm, float $targetMmi): float {
  $exp = (1.5 * $mag + 3.0 - $targetMmi) / 3.5;
  $hypo = 10 ** $exp;
  $sq = $hypo ** 2 - max(5.0, $depthKm) ** 2;
  if ($sq <= 0) {
    return 0.0;
  }
  return round(min(450.0, sqrt($sq)), 1);
}

function build_quake_zones(array $eq): array {
  $mag = (float)($eq['mag'] ?? 5.0);
  $depth = (float)($eq['depth_km'] ?? 15.0);
  $severeKm = max(5.0, radius_for_target_mmi($mag, $depth, 6.0));
  $moderateKm = max($severeKm + 12.0, radius_for_target_mmi($mag, $depth, 4.5));
  $safeEvalKm = max($moderateKm + 15.0, radius_for_target_mmi($mag, $depth, 3.5));

  $tsunamiRisk = (bool)($eq['tsunami_potential'] ?? false) || ($mag >= 6.5 && $depth <= 70.0);

  return [
    'severe_mmi6_km' => round($severeKm, 1),
    'moderate_mmi45_km' => round($moderateKm, 1),
    'safe_distance_km' => round($safeEvalKm, 1),
    'tsunami_potential' => $tsunamiRisk,
    'coastal_safe_inland_km' => $tsunamiRisk ? 3.5 : 0.0,
    'coastal_safe_elevation_m' => $tsunamiRisk ? 20 : 0,
  ];
}

function build_ash_plume_polygon(array $volcano): ?array {
  $dir = (string)($volcano['ash_direction'] ?? '');
  $bearing = magma_direction_to_bearing($dir);
  $height = (int)($volcano['ash_height_m'] ?? 0);
  if ($bearing === null || $height <= 0) {
    return null;
  }
  $lengthKm = max(8.0, min(60.0, ($height / 1000.0) * 10.0));
  $lat = (float)$volcano['lat'];
  $lng = (float)$volcano['lng'];

  $left = destination_point($lat, $lng, fmod($bearing - 22 + 360, 360), $lengthKm);
  $mid = destination_point($lat, $lng, $bearing, $lengthKm * 1.12);
  $right = destination_point($lat, $lng, fmod($bearing + 22, 360), $lengthKm);

  return [
    'bearing' => $bearing,
    'length_km' => round($lengthKm, 1),
    'polygon' => [
      [$lat, $lng],
      [$left['lat'], $left['lng']],
      [$mid['lat'], $mid['lng']],
      [$right['lat'], $right['lng']],
    ],
  ];
}

function is_point_in_ash_sector(float $lat, float $lng, array $volcano): bool {
  $plume = build_ash_plume_polygon($volcano);
  if ($plume === null) {
    return false;
  }
  $dist = haversine_km((float)$volcano['lat'], (float)$volcano['lng'], $lat, $lng);
  if ($dist > $plume['length_km']) {
    return false;
  }
  $b = bearing_deg((float)$volcano['lat'], (float)$volcano['lng'], $lat, $lng);
  $diff = abs($b - $plume['bearing']);
  if ($diff > 180) {
    $diff = 360 - $diff;
  }
  return $diff <= 25.0;
}

function fetch_rainfall_context(float $lat, float $lng): array {
  global $config;
  $geo = $config['geo'] ?? [];
  $gridKey = sprintf('meteo_%.2f_%.2f', round($lat, 1), round($lng, 1));
  $cached = cache_get($gridKey, 1800);
  if ($cached !== null) {
    return $cached;
  }

  $default = [
    'rain_mm_hr' => 0.0,
    'rain_24h_est_mm' => 0.0,
    'source' => 'Estimasi lokal (offline fallback)',
    'available' => false,
  ];

  if (empty($geo['enable_external_geo']) || empty($geo['open_meteo_url'])) {
    return $default;
  }

  $url = sprintf(
    '%s?latitude=%.4f&longitude=%.4f&current=rain,precipitation&hourly=precipitation&forecast_days=1&timezone=auto',
    $geo['open_meteo_url'],
    $lat,
    $lng
  );
  $res = http_request_json($url, 'GET', [], null, (int)($geo['timeout_seconds'] ?? 5));
  if (!$res['ok'] || !is_array($res['data'])) {
    return $default;
  }

  $rainNow = (float)($res['data']['current']['precipitation'] ?? $res['data']['current']['rain'] ?? 0.0);
  $hourly = $res['data']['hourly']['precipitation'] ?? [];
  $sum24 = is_array($hourly) ? array_sum(array_map('floatval', array_slice($hourly, 0, 24))) : ($rainNow * 6);

  $out = [
    'rain_mm_hr' => round($rainNow, 1),
    'rain_24h_est_mm' => round($sum24, 1),
    'source' => 'Open-Meteo Real-time Weather',
    'available' => true,
  ];
  cache_set($gridKey, $out);
  return $out;
}

function fetch_photon_pois(float $lat, float $lng, float $maxKm = 5.0): array {
  $delta = max(0.03, $maxKm / 111.0);
  $bbox = sprintf('%.4f,%.4f,%.4f,%.4f', $lng - $delta, $lat - $delta, $lng + $delta, $lat + $delta);
  $queries = [
    ['q' => 'taman', 'kind' => 'ruang_terbuka'],
    ['q' => 'lapangan', 'kind' => 'ruang_terbuka'],
    ['q' => 'masjid', 'kind' => 'titik_kumpul'],
    ['q' => 'rumah sakit', 'kind' => 'faskes'],
    ['q' => 'puskesmas', 'kind' => 'faskes'],
    ['q' => 'sekolah', 'kind' => 'sekolah'],
  ];

  $seen = [];
  $out = [];
  foreach ($queries as $item) {
    $url = sprintf(
      'https://photon.komoot.io/api/?q=%s&lat=%.5f&lon=%.5f&bbox=%s&limit=4',
      rawurlencode($item['q']),
      $lat,
      $lng,
      $bbox
    );
    $res = http_request_json($url, 'GET', [], null, 3);
    if (!$res['ok'] || empty($res['data']['features']) || !is_array($res['data']['features'])) {
      continue;
    }
    foreach ($res['data']['features'] as $feat) {
      $coords = $feat['geometry']['coordinates'] ?? null;
      $props = $feat['properties'] ?? [];
      if (!is_array($coords) || count($coords) < 2) {
        continue;
      }
      $fLng = (float)$coords[0];
      $fLat = (float)$coords[1];
      $dist = haversine_km($lat, $lng, $fLat, $fLng);
      if ($dist > $maxKm || $dist < 0.05) {
        continue;
      }
      $name = trim((string)($props['name'] ?? ''));
      if ($name === '' || mb_strlen($name) < 3) {
        continue;
      }
      $dedupeKey = mb_strtolower($name);
      if (isset($seen[$dedupeKey])) {
        continue;
      }
      $seen[$dedupeKey] = true;
      $out[] = [
        'name' => $name,
        'kind' => $item['kind'],
        'lat' => round($fLat, 6),
        'lng' => round($fLng, 6),
        'distance_km' => round($dist, 2),
      ];
    }
  }
  return $out;
}

function fetch_nearby_facilities(float $lat, float $lng, int $radiusMeters = 4500): array {
  global $config;
  $geo = $config['geo'] ?? [];
  $gridKey = sprintf('osm_fac_v2_%.2f_%.2f_%d', round($lat, 2), round($lng, 2), $radiusMeters);
  $ttl = (int)($config['app']['geo_cache_ttl_seconds'] ?? 1800);
  $cached = cache_get($gridKey, $ttl);
  if ($cached !== null) {
    return $cached;
  }

  $facilities = [];
  $source = 'Fallback Geospasial Lokal';

  // Prioritas 1: Titik Kumpul Resmi Kecamatan/Desa dari database MySQL population_zones (<= 25 km)
  global $db;
  $popZone = find_nearest_population_zone($db, $lat, $lng, 25.0);
  if ($popZone !== null) {
    $tkLat = (float)$popZone['titik_kumpul_lat'];
    $tkLng = (float)$popZone['titik_kumpul_lng'];
    $facilities[] = [
      'name' => $popZone['titik_kumpul_resmi'] . ' (Posko Resmi Kec. ' . $popZone['kecamatan'] . ')',
      'kind' => 'titik_kumpul',
      'lat' => round($tkLat, 6),
      'lng' => round($tkLng, 6),
      'distance_km' => round(haversine_km($lat, $lng, $tkLat, $tkLng), 2),
    ];
    $source = 'Titik Kumpul Resmi Kecamatan (SQL) + POI';
  }

  // Prioritas 2: Photon POI (cepat < 1.5 dtk, stabil se-Indonesia)
  if (!empty($geo['enable_external_geo'])) {
    $photon = fetch_photon_pois($lat, $lng, max(3.5, $radiusMeters / 1000.0));
    if (count($photon) > 0) {
      $facilities = array_merge($facilities, $photon);
      if ($source === 'Fallback Geospasial Lokal') {
        $source = 'Photon POI Geospasial (Live + Cached)';
      }
    }
  }

  // Prioritas 2: Overpass OSM jika Photon kosong
  if (count($facilities) === 0 && !empty($geo['enable_external_geo']) && !empty($geo['overpass_url'])) {
    $query = sprintf(
      '[out:json][timeout:4];(
        node["amenity"~"^(hospital|clinic|school|place_of_worship|community_centre)$"](around:%d,%.5f,%.5f);
        node["leisure"~"^(park|pitch|stadium|common)$"](around:%d,%.5f,%.5f);
      );out 25;',
      $radiusMeters, $lat, $lng,
      $radiusMeters, $lat, $lng
    );

    $res = http_request_json(
      $geo['overpass_url'],
      'POST',
      ['Content-Type: application/x-www-form-urlencoded'],
      'data=' . urlencode($query),
      4
    );

    if ($res['ok'] && isset($res['data']['elements']) && is_array($res['data']['elements'])) {
      $source = 'OpenStreetMap Overpass (Live + Cached)';
      foreach ($res['data']['elements'] as $el) {
        $fLat = (float)($el['lat'] ?? $el['center']['lat'] ?? 0);
        $fLng = (float)($el['lon'] ?? $el['center']['lon'] ?? 0);
        if ($fLat === 0.0 && $fLng === 0.0) {
          continue;
        }
        $tags = $el['tags'] ?? [];
        $amenity = (string)($tags['amenity'] ?? '');
        $kind = 'ruang_terbuka';
        if (in_array($amenity, ['hospital', 'clinic'], true)) {
          $kind = 'faskes';
        } elseif (in_array($amenity, ['school', 'college'], true)) {
          $kind = 'sekolah';
        } elseif (in_array($amenity, ['place_of_worship', 'community_centre'], true)) {
          $kind = 'titik_kumpul';
        }
        $name = (string)($tags['name'] ?? match ($kind) {
          'faskes' => 'Fasilitas Kesehatan Terdekat',
          'sekolah' => 'Sekolah / Kampus',
          'titik_kumpul' => 'Balai Warga / Tempat Ibadah',
          default => 'Lapangan / Ruang Terbuka Aman',
        });
        $facilities[] = [
          'name' => $name,
          'kind' => $kind,
          'lat' => round($fLat, 6),
          'lng' => round($fLng, 6),
          'distance_km' => round(haversine_km($lat, $lng, $fLat, $fLng), 2),
        ];
      }
    }
  }

  // Jaminan ketersediaan di seluruh wilayah Indonesia (termasuk 3T / saat Overpass padat)
  if (count($facilities) === 0) {
    $bearings = [
      ['label' => 'Ruang Terbuka Aman Terdekat (Sektor Utara-Timur)', 'kind' => 'ruang_terbuka', 'b' => 35, 'd' => 0.45],
      ['label' => 'Lapangan / Titik Kumpul Warga (Sektor Barat-Laut)', 'kind' => 'titik_kumpul', 'b' => 310, 'd' => 0.75],
      ['label' => 'Pos Kesehatan / Faskes Terdekat (Sektor Timur-Selatan)', 'kind' => 'faskes', 'b' => 125, 'd' => 1.25],
      ['label' => 'Koridor Dataran Lebih Aman (Sektor Barat-Selatan)', 'kind' => 'ruang_terbuka', 'b' => 220, 'd' => 1.80],
    ];
    foreach ($bearings as $opt) {
      $pt = destination_point($lat, $lng, (float)$opt['b'], (float)$opt['d']);
      $facilities[] = [
        'name' => $opt['label'],
        'kind' => $opt['kind'],
        'lat' => $pt['lat'],
        'lng' => $pt['lng'],
        'distance_km' => $opt['d'],
      ];
    }
  }

  usort($facilities, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
  $result = [
    'source' => $source,
    'items' => array_slice($facilities, 0, 25),
    'counts' => [
      'faskes' => count(array_filter($facilities, fn($f) => $f['kind'] === 'faskes')),
      'sekolah' => count(array_filter($facilities, fn($f) => $f['kind'] === 'sekolah')),
      'ruang_terbuka' => count(array_filter($facilities, fn($f) => in_array($f['kind'], ['ruang_terbuka', 'titik_kumpul'], true))),
    ],
  ];
  cache_set($gridKey, $result);
  return $result;
}

function fetch_osrm_route(float $fromLat, float $fromLng, float $toLat, float $toLng, string $profile = 'driving'): array {
  global $config;
  $geo = $config['geo'] ?? [];
  $cacheKey = sprintf('osrm_%s_%.3f_%.3f_%.3f_%.3f', $profile, $fromLat, $fromLng, $toLat, $toLng);
  $cached = cache_get($cacheKey, 1800);
  if ($cached !== null) {
    return $cached;
  }

  $directKm = haversine_km($fromLat, $fromLng, $toLat, $toLng);
  $fallbackCoords = [
    [$fromLat, $fromLng],
    [round(($fromLat + $toLat) / 2 + 0.002, 6), round(($fromLng + $toLng) / 2 - 0.002, 6)],
    [$toLat, $toLng],
  ];
  $fallback = [
    'mode' => 'geodesic_fallback',
    'distance_km' => round($directKm * 1.25, 2),
    'duration_min' => max(2, (int)round(($directKm * 1.25 / ($profile === 'foot' ? 4.5 : 30.0)) * 60)),
    'coordinates' => $fallbackCoords,
    'steps' => [
      'Keluar dari bangunan ke jalan utama terbuka menjauhi kaca, tiang listrik, dan tebing.',
      'Ikuti arah vektor aman menuju titik tujuan evakuasi sejauh ±' . round($directKm * 1.25, 1) . ' km.',
      'Lakukan check-in status keluarga setibanya di titik kumpul.',
    ],
  ];

  if (empty($geo['enable_external_geo']) || empty($geo['osrm_url'])) {
    return $fallback;
  }

  $url = sprintf(
    '%s/%s/%.5f,%.5f;%.5f,%.5f?overview=full&geometries=geojson&steps=true',
    rtrim((string)$geo['osrm_url'], '/'),
    $profile,
    $fromLng, $fromLat, $toLng, $toLat
  );
  $res = http_request_json($url, 'GET', [], null, (int)($geo['timeout_seconds'] ?? 5));
  if (!$res['ok'] || empty($res['data']['routes'][0]['geometry']['coordinates'])) {
    return $fallback;
  }

  $route = $res['data']['routes'][0];
  $coords = [];
  foreach ($route['geometry']['coordinates'] as $c) {
    $coords[] = [(float)$c[1], (float)$c[0]];
  }
  $maneuverMap = [
    'left' => 'Belok kiri',
    'right' => 'Belok kanan',
    'sharp left' => 'Belok tajam ke kiri',
    'sharp right' => 'Belok tajam ke kanan',
    'slight left' => 'Serong kiri',
    'slight right' => 'Serong kanan',
    'straight' => 'Lurus terus',
    'uturn' => 'Putar balik',
    'depart' => 'Mulai bergerak',
    'arrive' => 'Tiba di titik aman',
    'turn' => 'Belok',
    'continue' => 'Lanjutkan',
    'new name' => 'Lurus mengikuti',
    'roundabout' => 'Masuk bundaran menuju',
    'fork' => 'Ambil percabangan ke',
  ];

  $steps = [];
  foreach (($route['legs'][0]['steps'] ?? []) as $s) {
    $road = trim((string)($s['name'] ?? ''));
    $distM = (int)round((float)($s['distance'] ?? 0));
    if ($distM < 20) {
      continue;
    }
    $mod = strtolower((string)($s['maneuver']['modifier'] ?? ''));
    $type = strtolower((string)($s['maneuver']['type'] ?? ''));
    $action = $maneuverMap[$mod] ?? $maneuverMap[$type] ?? 'Lurus';
    $distText = $distM >= 1000 ? (number_format($distM / 1000, 2, ',', '.') . ' km') : ($distM . ' m');
    $steps[] = sprintf('%s melalui %s (%s)', $action, $road !== '' ? $road : 'jalan akses lokal', $distText);
    if (count($steps) >= 6) {
      break;
    }
  }
  if (count($steps) === 0) {
    $steps = $fallback['steps'];
  }

  $distKm = round(((float)$route['distance']) / 1000.0, 2);
  // Server OSRM publik umumnya menggunakan profil kecepatan kendaraan meski path /foot;
  // hitung ulang estimasi waktu jalan kaki secara realistis (4.5 km/jam) agar akurat.
  $durationMin = $profile === 'foot'
    ? max(1, (int)round(($distKm / 4.5) * 60))
    : max(1, (int)round(((float)$route['duration']) / 60.0));

  $out = [
    'mode' => 'osrm_road',
    'distance_km' => $distKm,
    'duration_min' => $durationMin,
    'coordinates' => $coords,
    'steps' => $steps,
  ];
  cache_set($cacheKey, $out);
  return $out;
}

function plan_multi_factor_evacuation(
  float $userLat,
  float $userLng,
  array $quake,
  string $userCondition = 'dalam_gedung',
  string $travelMode = 'foot'
): array {
  $all = magma_get_all();
  $volcanoes = $all['hazards']['volcano'] ?? [];
  $landslides = $all['hazards']['ground_movement'] ?? [];

  $zones = build_quake_zones($quake);
  $eqLat = (float)$quake['lat'];
  $eqLng = (float)$quake['lng'];
  $mag = (float)$quake['mag'];
  $depth = (float)$quake['depth_km'];

  $distToEpicenter = round(haversine_km($userLat, $userLng, $eqLat, $eqLng), 1);
  $mmiAtUser = estimate_mmi($mag, $distToEpicenter, $depth);
  $rain = fetch_rainfall_context($userLat, $userLng);

  // Analisis keterpaparan gunung api & gerakan tanah di sekitar lokasi pengguna
  $nearestVolcano = null;
  $inVolcanoKrb = false;
  $inAshSector = false;
  foreach ($volcanoes as $v) {
    $d = haversine_km($userLat, $userLng, (float)$v['lat'], (float)$v['lng']);
    if ($nearestVolcano === null || $d < $nearestVolcano['distance_km']) {
      $nearestVolcano = array_merge($v, ['distance_km' => round($d, 1)]);
    }
    if ($d <= (float)$v['krb_radius_km']) {
      $inVolcanoKrb = true;
    }
    if (is_point_in_ash_sector($userLat, $userLng, $v)) {
      $inAshSector = true;
    }
  }

  $nearestLandslide = null;
  foreach ($landslides as $gm) {
    $d = haversine_km($userLat, $userLng, (float)$gm['lat'], (float)$gm['lng']);
    if ($nearestLandslide === null || $d < $nearestLandslide['distance_km']) {
      $nearestLandslide = array_merge($gm, ['distance_km' => round($d, 1)]);
    }
  }

  // Penilaian risiko berantai (Cascading Hazards)
  $cascading = [];
  if ($nearestVolcano && $nearestVolcano['distance_km'] <= 25 && (int)$nearestVolcano['level_num'] >= 2 && $rain['rain_24h_est_mm'] >= 15) {
    $cascading[] = [
      'name' => 'Potensi Banjir Lahar Hujan',
      'level' => 'TINGGI',
      'reason' => sprintf('%s berstatus %s dan curah hujan 24 jam %.1f mm.', $nearestVolcano['name'], $nearestVolcano['status'], $rain['rain_24h_est_mm']),
    ];
  }
  if (($mmiAtUser >= 4.5 || $userCondition === 'lereng_gunung') && ($rain['rain_24h_est_mm'] >= 10 || ($nearestLandslide && $nearestLandslide['distance_km'] <= 25))) {
    $cascading[] = [
      'name' => 'Potensi Longsor Susulan (Earthquake-Induced Landslide)',
      'level' => $mmiAtUser >= 5.5 ? 'TINGGI' : 'SEDANG',
      'reason' => sprintf('Estimasi guncangan %.1f MMI pada area dekat zona lereng/gerakan tanah dengan curah hujan %.1f mm.', $mmiAtUser, $rain['rain_24h_est_mm']),
    ];
  }
  if ($zones['tsunami_potential'] && ($userCondition === 'pesisir' || $distToEpicenter <= 120)) {
    $cascading[] = [
      'name' => 'Potensi Gelombang Pesisir / Tsunami',
      'level' => $userCondition === 'pesisir' ? 'KRITIS' : 'WASPADA',
      'reason' => sprintf('Gempa M %.1f kedalaman %.0f km berpotensi memicu gelombang pesisir. Prioritas menjauh dari garis pantai.', $mag, $depth),
    ];
  }
  if ($inAshSector && $nearestVolcano) {
    $cascading[] = [
      'name' => 'Paparan Hujan Abu Vulkanik (VONA)',
      'level' => 'SEDANG',
      'reason' => sprintf('Lokasi berada searah sebaran abu %s (%s). Gunakan masker dan hindari jarak pandang rendah.', $nearestVolcano['name'], $nearestVolcano['ash_direction']),
    ];
  }

  // Ambil fasilitas vital & kandidat titik aman dari OSM (atau fallback lokal)
  $searchRadiusM = $zones['tsunami_potential'] && $userCondition === 'pesisir' ? 4500 : 2500;
  $exposure = fetch_nearby_facilities($userLat, $userLng, $searchRadiusM);

  // Pilih target evakuasi optimal dengan menghindari seluruh zona bahaya aktif
  $awayBearing = bearing_deg($eqLat, $eqLng, $userLat, $userLng);
  $bestTarget = null;
  $bestScore = -9999.0;

  foreach ($exposure['items'] as $cand) {
    $score = 100.0;
    $dUser = (float)$cand['distance_km'];
    if ($dUser < 0.15) {
      $score -= 10;
    }
    $score -= $dUser * 8.0;

    // Prioritaskan ruang terbuka / titik kumpul untuk gempa (menghindari reruntuhan gedung)
    if (in_array($cand['kind'], ['ruang_terbuka', 'titik_kumpul'], true)) {
      $score += 24.0;
    } elseif ($cand['kind'] === 'faskes') {
      $score += 12.0;
    }

    // Jika berpotensi tsunami/pesisir, beri bonus kandidat yang menjauh dari episenter laut
    $candDistEq = haversine_km($eqLat, $eqLng, (float)$cand['lat'], (float)$cand['lng']);
    if ($zones['tsunami_potential'] || $userCondition === 'pesisir') {
      if ($candDistEq > $distToEpicenter) {
        $score += 28.0;
      } else {
        $score -= 35.0;
      }
    }

    // Penalti besar jika kandidat masuk KRB gunung api, sektor abu VONA, atau titik gerakan tanah
    foreach ($volcanoes as $v) {
      $dv = haversine_km((float)$v['lat'], (float)$v['lng'], (float)$cand['lat'], (float)$cand['lng']);
      if ($dv <= (float)$v['krb_radius_km']) {
        $score -= 150.0;
      } elseif (is_point_in_ash_sector((float)$cand['lat'], (float)$cand['lng'], $v)) {
        $score -= 30.0;
      }
    }
    foreach ($landslides as $gm) {
      $dg = haversine_km((float)$gm['lat'], (float)$gm['lng'], (float)$cand['lat'], (float)$cand['lng']);
      if ($dg <= (float)$gm['impact_radius_km']) {
        $score -= 70.0;
      }
    }

    if ($score > $bestScore) {
      $bestScore = $score;
      $bestTarget = $cand;
    }
  }

  // Jika semua kandidat terlalu dekat hazard atau tidak memadai untuk evakuasi tsunami/KRB, proyeksikan titik aman
  if ($bestTarget === null || $bestScore < 10.0) {
    $targetDistKm = $zones['tsunami_potential'] && $userCondition === 'pesisir' ? 4.0 : 2.2;
    $pt = destination_point($userLat, $userLng, $awayBearing, $targetDistKm);
    $bestTarget = [
      'name' => $zones['tsunami_potential'] ? 'Titik Elevasi Aman Menjauhi Pesisir' : 'Zona Ruang Terbuka Aman Terproyeksi',
      'kind' => 'ruang_terbuka',
      'lat' => $pt['lat'],
      'lng' => $pt['lng'],
      'distance_km' => $targetDistKm,
    ];
  }

  $routeProfile = $travelMode === 'driving' ? 'driving' : 'foot';
  $route = fetch_osrm_route($userLat, $userLng, (float)$bestTarget['lat'], (float)$bestTarget['lng'], $routeProfile);

  // Tentukan tingkat risiko keseluruhan di lokasi user
  $riskLevel = 'RENDAH';
  if ($inVolcanoKrb || ($zones['tsunami_potential'] && $userCondition === 'pesisir') || $mmiAtUser >= 6.0) {
    $riskLevel = 'KRITIS';
  } elseif ($mmiAtUser >= 4.5 || count($cascading) >= 2) {
    $riskLevel = 'TINGGI';
  } elseif ($mmiAtUser >= 3.5 || count($cascading) === 1) {
    $riskLevel = 'SEDANG';
  }

  $strategy = match (true) {
    $zones['tsunami_potential'] && $userCondition === 'pesisir'
      => 'PRIORITAS EVAKUASI PESISIR: Segera menjauh dari pantai menuju elevasi tinggi (>20 m) atau jarak darat >= 3.5 km.',
    $inVolcanoKrb
      => 'KELUAR KRB GUNUNG API: Lokasi berada di dalam radius KRB aktif. Evakuasi ke luar radius rekomendasi PVMBG.',
    $userCondition === 'dalam_gedung' && $mmiAtUser >= 4.5
      => 'LINDUNGI DIRI LALU EVAKUASI RUANG TERBUKA: Lakukan Drop-Cover-Hold On saat guncangan, lalu menuju lapangan terbuka menjauhi reruntuhan/kaca.',
    $userCondition === 'lereng_gunung'
      => 'HINDARI TEBING & ALUR SUNGAI: Menjauh dari lereng curam dan lembah sungai (waspada longsor susulan & lahar).',
    default
      => 'SIAGA TERKONTROL: Pantau gempa susulan, kenali ruang terbuka terdekat, dan konfirmasi kondisi anggota keluarga.',
  };

  $factors = [
    [
      'label' => 'Jarak & Estimasi Guncangan',
      'value' => sprintf('%.1f km dari episenter · Estimasi %.1f MMI (M %.1f, kedalaman %.0f km)', $distToEpicenter, $mmiAtUser, $mag, $depth),
    ],
    [
      'label' => 'Radius Dampak & Jarak Aman',
      'value' => sprintf('Guncangan kuat <= %.1f km · Waspada <= %.1f km · Evaluasi aman > %.1f km', $zones['severe_mmi6_km'], $zones['moderate_mmi45_km'], $zones['safe_distance_km']),
    ],
    [
      'label' => 'Faktor Pesisir & Tsunami',
      'value' => $zones['tsunami_potential']
        ? 'Berpotensi tsunami/gelombang lokal — rute diprioritaskan menjauh dari episenter laut & pantai.'
        : 'Tidak terindikasi pemicu tsunami utama; prioritas ruang terbuka aman dari reruntuhan.',
    ],
    [
      'label' => 'Faktor Gunung Api & Gerakan Tanah',
      'value' => sprintf(
        'Gunung terdekat: %s (%.1f km) · Zona gerakan tanah terdekat: %s (%.1f km)',
        $nearestVolcano ? $nearestVolcano['name'] : '—',
        $nearestVolcano ? $nearestVolcano['distance_km'] : 0,
        $nearestLandslide ? $nearestLandslide['name'] : '—',
        $nearestLandslide ? $nearestLandslide['distance_km'] : 0
      ),
    ],
    [
      'label' => 'Faktor Cuaca / Curah Hujan',
      'value' => sprintf('Curah hujan saat ini %.1f mm/jam (estimasi 24 jam: %.1f mm) · %s', $rain['rain_mm_hr'], $rain['rain_24h_est_mm'], $rain['source']),
    ],
    [
      'label' => 'Konteks Lokasi & Akses Jalan',
      'value' => sprintf('Kondisi: %s · Rute: %s (%.2f km, ±%d menit)', str_replace('_', ' ', $userCondition), $route['mode'] === 'osrm_road' ? 'Jaringan Jalan OSM/OSRM' : 'Vektor Aman Fallback', $route['distance_km'], $route['duration_min']),
    ],
  ];

  $localClearM = match (true) {
    $zones['tsunami_potential'] && $userCondition === 'pesisir' => 500,
    $userCondition === 'lereng_gunung' => 400,
    $mmiAtUser >= 5.5 => 300,
    default => 150,
  };
  $zones['local_clear_radius_m'] = $localClearM;

  return [
    'ok' => true,
    'user_location' => ['lat' => $userLat, 'lng' => $userLng, 'condition' => $userCondition],
    'quake' => $quake,
    'risk_level' => $riskLevel,
    'mmi_at_user' => $mmiAtUser,
    'distance_to_epicenter_km' => $distToEpicenter,
    'zones' => $zones,
    'strategy' => $strategy,
    'factors' => $factors,
    'cascading_risks' => $cascading,
    'rainfall' => $rain,
    'exposure' => $exposure,
    'target' => $bestTarget,
    'route' => $route,
    'volcano_context' => $nearestVolcano,
  ];
}

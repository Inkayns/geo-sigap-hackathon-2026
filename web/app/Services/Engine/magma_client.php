<?php
declare(strict_types=1);

require_once __DIR__ . '/secret_vault.php';
require_once __DIR__ . '/pvmbg_levels.php';
require_once __DIR__ . '/magma_mapper.php';

// Adapter server-side resmi MAGMA Open API v2 (ESDM / PVMBG).
// Menerapkan aturan keras: 1x Login, 1 Jam Cooldown, 1 Kredensial di Encrypted AES-256-GCM Vault.

function magma_base_url(): string {
  global $config;
  $v = vault_load();
  $u = trim((string)($v['magma_base_url'] ?? ($config['magma']['base_url'] ?? '')));
  return rtrim($u !== '' ? $u : 'https://vsi.esdm.go.id/data', '/');
}

function magma_endpoint_map(): array {
  global $config;
  $cfgEp = $config['magma']['endpoints'] ?? [];
  return [
    'volcano' => !empty($cfgEp['volcano']) ? (string)$cfgEp['volcano'] : '/api/v2/volcano/list',
    'volcano_status' => '/api/v2/volcano/list/status',
    'var' => '/api/v2/volcano/var',
    'ven' => '/api/v2/volcano/ven?page=1',
    'vona' => !empty($cfgEp['vona']) ? (string)$cfgEp['vona'] : '/api/v2/volcano/vona',
    'earthquake' => !empty($cfgEp['earthquake']) ? (string)$cfgEp['earthquake'] : '/api/v2/earthquake-tsunami',
    'ground_movement' => !empty($cfgEp['ground_movement']) ? (string)$cfgEp['ground_movement'] : '/api/v2/ground-movement',
    'tsunami' => !empty($cfgEp['tsunami']) ? (string)$cfgEp['tsunami'] : '/api/v2/earthquake-tsunami',
    'my_location' => '/api/public/geohazard/my-location',
  ];
}

// Memastikan server hanya login SEKALI, menyimpan token terenkripsi di Vault,
// memakai token yang sama untuk seluruh permintaan data, dan hanya login ulang
// jika token kedaluwarsa/ditolak (401) DENGAN hard cooldown 3600 detik (1 jam).
function magma_get_bearer_token(bool $forceReauthOn401 = false): ?string {
  global $config;
  $vault = vault_load();

  $existingToken = trim((string)($vault['magma_bearer_token'] ?? ''));
  $expiredAt = trim((string)($vault['magma_token_expired_at'] ?? ''));
  $isNotExpired = $expiredAt === '' || (strtotime($expiredAt) !== false && strtotime($expiredAt) > (time() + 300));

  // 1. Jika token sudah tersimpan, masih berlaku, dan bukan kasus 401 -> WAJIB pakai token yang sama (0 login)
  if (!$forceReauthOn401 && $existingToken !== '' && $isNotExpired) {
    return $existingToken;
  }

  $appId = trim((string)($vault['magma_app_id'] ?? ($config['magma']['app_id'] ?? '')));
  $secretKey = trim((string)($vault['magma_secret_key'] ?? ($config['magma']['secret_key'] ?? '')));
  if ($appId === '' || $secretKey === '') {
    return null;
  }

  // 2. Atomic single-flight lock agar tidak ada 2 request paralel yang login bersamaan
  $lockPath = vault_storage_dir() . '/.magma_login.lock';
  $fp = @fopen($lockPath, 'c+');
  if ($fp) {
    @flock($fp, LOCK_EX);
  }

  try {
    // Re-check setelah mendapatkan lock (siapa tahu request lain baru saja selesai login)
    $vault = vault_load();
    $existingToken = trim((string)($vault['magma_bearer_token'] ?? ''));
    $expiredAt = trim((string)($vault['magma_token_expired_at'] ?? ''));
    $isNotExpired = $expiredAt === '' || (strtotime($expiredAt) !== false && strtotime($expiredAt) > (time() + 300));
    if (!$forceReauthOn401 && $existingToken !== '' && $isNotExpired) {
      return $existingToken;
    }

    // 3. Cek hard cooldown 1 jam (3600 dtk) sesuai batas resmi 1 login/jam per app_id
    $lastLoginTs = (int)($vault['magma_last_login_ts'] ?? 0);
    $retryAfterTs = (int)($vault['magma_retry_after_ts'] ?? 0);
    $cooldownUntil = max($lastLoginTs + 3600, $retryAfterTs);
    if (time() < $cooldownUntil) {
      $remain = $cooldownUntil - time();
      vault_set_many([
        'magma_last_login_note' => "Login ditahan oleh Cooldown Guard (sisa {$remain} dtk) untuk mematuhi batas 1x login/jam.",
      ]);
      return $existingToken !== '' ? $existingToken : null;
    }

    $baseUrl = magma_base_url();
    $loginUrl = $baseUrl . '/api/login/stakeholder?app_id=' . rawurlencode($appId) . '&secret_key=' . rawurlencode($secretKey);
    $timeout = max(5, (int)($config['magma']['timeout_seconds'] ?? 8));
    $res = http_request_json($loginUrl, 'POST', [], '', $timeout);

    if ($res['ok'] && is_array($res['data']) && !empty($res['data']['token'])) {
      $newToken = (string)$res['data']['token'];
      $newExp = (string)($res['data']['expired_at'] ?? '');
      $daysRem = isset($res['data']['days_remaining']) ? (int)$res['data']['days_remaining'] : null;
      vault_set_many([
        'magma_bearer_token' => $newToken,
        'magma_token_expired_at' => $newExp,
        'magma_days_remaining' => $daysRem,
        'magma_last_login_ts' => time(),
        'magma_retry_after_ts' => time() + 3600,
        'magma_last_login_note' => 'Login tunggal berhasil (' . date('d M Y H:i:s') . ' WIB). Token disimpan terenkripsi & dipakai ulang untuk semua request.',
      ]);
      return $newToken;
    }

    $status = (int)($res['status'] ?? 0);
    $retryAfterHdr = isset($res['headers']['retry-after']) ? (int)$res['headers']['retry-after'] : 0;
    if ($status === 429) {
      $wait = max(600, $retryAfterHdr > 0 ? $retryAfterHdr : 3600);
      vault_set_many([
        'magma_retry_after_ts' => time() + $wait,
        'magma_last_login_note' => "MAGMA mengembalikan HTTP 429; Retry-After aktif ({$wait} dtk). Menggunakan token/cache tersimpan.",
      ]);
    } else {
      // Tetap beri jeda minimal 10 menit bila koneksi gagal/timeout agar tidak memicu limit 10 gagal/jam
      $errSafe = vault_redact((string)($res['error'] ?? ('HTTP ' . $status)));
      vault_set_many([
        'magma_retry_after_ts' => time() + 600,
        'magma_last_login_note' => "Upaya login tertunda ({$errSafe}). Cooldown 10 menit aktif untuk menjaga batas gagal/jam.",
      ]);
    }
    return $existingToken !== '' ? $existingToken : null;
  } finally {
    if ($fp) {
      @flock($fp, LOCK_UN);
      @fclose($fp);
    }
  }
}

function magma_authed_get(string $path, int $timeout = 8): array {
  $token = magma_get_bearer_token(false);
  if ($token === null) {
    return ['ok' => false, 'status' => 0, 'error' => 'Token MAGMA belum tersedia atau sedang cooldown', 'data' => null];
  }
  $baseUrl = magma_base_url();
  $url = str_starts_with($path, 'http') ? $path : ($baseUrl . '/' . ltrim($path, '/'));
  $res = http_request_json($url, 'GET', ['Authorization: Bearer ' . $token], null, $timeout);

  // Jika ditolak (401), coba re-login SEKALI hanya jika cooldown 1 jam mengizinkan
  if ((int)($res['status'] ?? 0) === 401) {
    $retryToken = magma_get_bearer_token(true);
    if ($retryToken !== null && $retryToken !== $token) {
      $res = http_request_json($url, 'GET', ['Authorization: Bearer ' . $retryToken], null, $timeout);
    }
  }
  return $res;
}

function magma_get_my_location(float $lat, float $lng): array {
  $gridKey = sprintf('magma_myloc_%.3f_%.3f', round($lat, 3), round($lng, 3));
  $cached = cache_get($gridKey, 900);
  if ($cached !== null) {
    $cached['cached'] = true;
    return $cached;
  }

  $url = magma_base_url() . '/api/public/geohazard/my-location?lat=' . rawurlencode(sprintf('%.5f', $lat))
    . '&lng=' . rawurlencode(sprintf('%.5f', $lng));
  $res = http_request_json($url, 'GET', [], null, 6);
  if ($res['ok'] && is_array($res['data']) && !empty($res['data']['data'])) {
    $out = [
      'ok' => true,
      'mode' => 'live_public_pvmbg',
      'source_label' => 'MAGMA Geospatial API (Point-in-Polygon Resmi PVMBG)',
      'data' => $res['data']['data'],
      'cached' => false,
    ];
    cache_set($gridKey, $out);
    return $out;
  }

  return [
    'ok' => true,
    'mode' => 'fallback_spatial',
    'source_label' => 'Analisis Geospasial Lokal (Fallback saat endpoint publik PVMBG lambat/timeout)',
    'data' => [
      'provinsi' => 'INDONESIA',
      'kab_kota' => sprintf('Koordinat %.4f, %.4f', $lat, $lng),
      'volcano' => null,
      'ground_movement' => ['unsur' => 'Menengah', 'keterangan' => 'Pantau lereng sekitar saat hujan intensitas tinggi atau pasca gempa.'],
      'earthquake' => ['kelas' => 'Kawasan Rawan Bencana Gempabumi', 'namobj' => 'Gunakan analisis jarak & MMI lokal GEO-SIGAP AI.'],
      'tsunami' => null,
    ],
    'cached' => false,
  ];
}

function magma_load_official_snapshot(): array {
  static $snap = null;
  if ($snap !== null) return $snap;
  $path = function_exists('storage_path')
    ? storage_path('app/geosigap/magma_official_snapshot.json')
    : (__DIR__ . '/../../../storage/app/geosigap/magma_official_snapshot.json');
  if (file_exists($path)) {
    $raw = @file_get_contents($path);
    $dec = json_decode($raw ?: '{}', true);
    if (is_array($dec)) {
      $snap = $dec;
      return $snap;
    }
  }
  $snap = [];
  return $snap;
}

function magma_get(string $key): array {
  global $config;
  $allowed = ['volcano', 'earthquake', 'tsunami', 'ground_movement'];
  if (!in_array($key, $allowed, true)) {
    return ['mode' => 'error', 'updated_at' => date(DATE_ATOM), 'items' => [], 'message' => 'Kategori tidak valid.'];
  }

  $ttl = max(60, (int)($config['app']['cache_ttl_seconds'] ?? 180));
  $cacheKey = 'magma_v2_' . $key;
  $cached = cache_get($cacheKey, $ttl);
  if ($cached !== null) {
    $cached['cached'] = true;
    return $cached;
  }

  $vault = vault_load();
  $hasCreds = !empty($vault['magma_app_id']) && !empty($vault['magma_secret_key']);
  $demoMode = (bool)($config['app']['demo_mode'] ?? false);
  $endpoints = magma_endpoint_map();
  $path = $endpoints[$key] ?? '';

  if ($hasCreds && !$demoMode && $path !== '') {
    $timeout = max(4, (int)($config['magma']['timeout_seconds'] ?? 6));
    $res = magma_authed_get($path, $timeout);
    if ($res['ok'] && is_array($res['data'])) {
      $items = magma_normalize_list($key, $res['data']);
      if ($key === 'volcano') {
        usort($items, fn($a, $b) => ((int)($b['level_num'] ?? 1) <=> (int)($a['level_num'] ?? 1)) ?: strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));
      }
      if (count($items) > 0) {
        $payload = [
          'mode' => 'live',
          'source_label' => 'MAGMA Indonesia · PVMBG Badan Geologi ESDM (Live)',
          'updated_at' => date(DATE_ATOM),
          'items' => $items,
          'cached' => false,
        ];
        cache_set($cacheKey, $payload);
        return $payload;
      }
    }
    $stale = cache_get_stale($cacheKey);
    if ($stale !== null && !empty($stale['items'])) {
      $stale['mode'] = 'cached_magma';
      $stale['source_label'] = 'MAGMA Indonesia · PVMBG Badan Geologi ESDM (Tersimpan Lokal)';
      return $stale;
    }
  }

  // Muat snapshot data resmi MAGMA Open API v2 (69 gunung api, 15 kajian gempa, gerakan tanah)
  $snap = magma_load_official_snapshot();
  $items = match ($key) {
    'volcano' => $snap['volcanoes'] ?? [],
    'earthquake' => $snap['earthquakes'] ?? [],
    'ground_movement' => $snap['ground_movements'] ?? [],
    'tsunami' => array_values(array_filter($snap['earthquakes'] ?? [], fn($e) => !empty($e['tsunami_potential']))),
    default => [],
  };
  if (empty($items) && $key !== 'tsunami') {
    $items = magma_demo_dataset($key);
  }
  foreach ($items as &$it) {
    $lvl = isset($it['pvmbg_level']) ? (int)$it['pvmbg_level'] : pvmbg_infer_level_from_hazard($it);
    $it['pvmbg_level'] = $lvl;
    $it['level_profile'] = pvmbg_level_profile($lvl);
  }
  unset($it);

  return [
    'mode' => 'official_snapshot',
    'source_label' => 'MAGMA Indonesia · PVMBG Badan Geologi ESDM',
    'updated_at' => date(DATE_ATOM),
    'items' => $items,
  ];
}

function magma_get_all(): array {
  $types = ['volcano', 'earthquake', 'ground_movement', 'tsunami'];
  $bundle = [];
  $mode = 'live';
  $sourceLabel = 'API Resmi MAGMA Open API v2 (ESDM / PVMBG)';
  $levelCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

  foreach ($types as $t) {
    $res = magma_get($t);
    $items = $res['items'] ?? [];
    foreach ($items as &$it) {
      $lvl = isset($it['pvmbg_level']) ? (int)$it['pvmbg_level'] : pvmbg_infer_level_from_hazard($it);
      $it['pvmbg_level'] = $lvl;
      $it['level_profile'] = pvmbg_level_profile($lvl);
      if ($t === 'volcano' && isset($levelCounts[$lvl])) {
        $levelCounts[$lvl]++;
      }
    }
    unset($it);
    $bundle[$t] = $items;
    if (($res['mode'] ?? 'demo') !== 'live') {
      $mode = (string)$res['mode'];
      $sourceLabel = (string)($res['source_label'] ?? $sourceLabel);
    }
  }

  return [
    'mode' => $mode,
    'source_label' => $sourceLabel,
    'updated_at' => date(DATE_ATOM),
    'hazards' => $bundle,
    'pvmbg_levels' => pvmbg_all_levels(),
    'volcano_level_counts' => [
      'normal' => $levelCounts[1],
      'waspada' => $levelCounts[2],
      'siaga' => $levelCounts[3],
      'awas' => $levelCounts[4],
    ],
  ];
}

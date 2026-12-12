<?php
declare(strict_types=1);

// Dataset kependudukan & registrasi warga berbasis pemerintah (zero-install push)
// Mencakup 12 desa/kecamatan sekitar gunung api aktif + 6 wilayah jauh (>150 km).

function default_population_zones_seed(): array {
  return [
    ['MER_CANGKRINGAN', 'dekat_gunung', 'Cangkringan', 'Desa Glagaharjo', 'Kab. Sleman', 'DI Yogyakarta', -7.601200, 110.457800, 4180, 1290, 740, 'Barak Pengungsian Glagaharjo', -7.651200, 110.461500, 1800, 'G. Merapi', 6.4],
    ['MER_DUKUN', 'dekat_gunung', 'Dukun', 'Desa Krinjing', 'Kab. Magelang', 'Jawa Tengah', -7.548900, 110.371200, 3620, 1110, 625, 'Lapangan Desa Dukun', -7.562400, 110.335800, 1600, 'G. Merapi', 7.8],
    ['MER_SELO', 'dekat_gunung', 'Selo', 'Desa Tlogolele', 'Kab. Boyolali', 'Jawa Tengah', -7.498100, 110.421500, 2890, 885, 510, 'TPPS Tlogolele / Lapangan Selo', -7.484200, 110.449000, 1400, 'G. Merapi', 5.2],
    ['SMR_PRONOJIWO', 'dekat_gunung', 'Pronojiwo', 'Desa Supiturang', 'Kab. Lumajang', 'Jawa Timur', -8.188500, 112.952400, 6450, 1980, 1120, 'Lapangan Kecamatan Pronojiwo', -8.212100, 112.941200, 2500, 'G. Semeru', 10.2],
    ['SMR_CANDIPURO', 'dekat_gunung', 'Candipuro', 'Desa Sumberwuluh', 'Kab. Lumajang', 'Jawa Timur', -8.176800, 113.025500, 8120, 2490, 1390, 'Lapangan Penanggal Candipuro', -8.165400, 113.071800, 3200, 'G. Semeru', 13.8],
    ['AWU_TAHUNA', 'dekat_gunung', 'Tahuna', 'Kel. Sawang Bendar', 'Kab. Kep. Sangihe', 'Sulawesi Utara', 3.612400, 125.489200, 5340, 1540, 890, 'Lapangan Gesit Tahuna', 3.606800, 125.495100, 2400, 'G. Awu', 6.8],
    ['AWU_TABUKAN', 'dekat_gunung', 'Tabukan Utara', 'Desa Petta', 'Kab. Kep. Sangihe', 'Sulawesi Utara', 3.652000, 125.541800, 4710, 1380, 760, 'Balai Evakuasi Kecamatan Petta', 3.649500, 125.556200, 1900, 'G. Awu', 8.4],
    ['IBU_GAMICI', 'dekat_gunung', 'Ibu', 'Desa Gam Ici', 'Kab. Halmahera Barat', 'Maluku Utara', 1.498500, 127.571200, 3140, 920, 530, 'Posko Pengungsian Tongute Ternate', 1.501200, 127.542500, 1500, 'G. Ibu', 6.1],
    ['KRA_RAJABASA', 'dekat_gunung', 'Rajabasa', 'Desa Canti', 'Kab. Lampung Selatan', 'Lampung', -5.792400, 105.611800, 5890, 1720, 940, 'Bukit Evakuasi Way Muli', -5.774500, 105.631200, 2200, 'G. Anak Krakatau', 46.5],
    ['TKP_LEMBANG', 'dekat_gunung', 'Lembang', 'Desa Cikole', 'Kab. Bandung Barat', 'Jawa Barat', -6.784500, 107.641200, 11240, 3410, 1850, 'Alun-Alun Kecamatan Lembang', -6.811800, 107.617500, 4000, 'G. Tangkuban Parahu', 4.9],
    ['GED_CIPANAS', 'dekat_gunung', 'Cipanas', 'Desa Ciloto', 'Kab. Cianjur', 'Jawa Barat', -6.721500, 107.018500, 9630, 2890, 1540, 'Lapangan Istana Cipanas', -6.734200, 107.041200, 3500, 'G. Gede', 7.5],
    ['LWT_WULANGGITANG', 'dekat_gunung', 'Wulanggitang', 'Desa Dulipali', 'Kab. Flores Timur', 'Nusa Tenggara Timur', -8.524500, 122.728500, 3480, 980, 615, 'Posko Lapangan Boru', -8.541800, 122.681200, 1800, 'G. Lewotobi Laki-laki', 5.6],

    // 2 Wilayah Zona Penyangga (10-50 km — Tidak Perlu Mengungsi, Antisipasi Abu & Lahar)
    ['MER_MLATI', 'penyangga_50km', 'Mlati', 'Desa Sinduadi', 'Kab. Sleman', 'DI Yogyakarta', -7.734500, 110.367200, 15240, 4610, 2140, 'Lapangan Denggung Sleman', -7.716500, 110.355200, 4200, 'G. Merapi', 23.2],
    ['MER_KLATEN', 'penyangga_50km', 'Klaten Utara', 'Desa Karanganom', 'Kab. Klaten', 'Jawa Tengah', -7.684200, 110.612400, 13850, 4120, 1920, 'Alun-Alun Kota Klaten', -7.705500, 110.601800, 4500, 'G. Merapi', 24.3],

    // 2 Wilayah Zona Regional (50-150 km — Aman, Info Arah Angin & Perjalanan)
    ['MER_SOLO', 'regional_150km', 'Banjarsari', 'Kel. Manahan', 'Kota Surakarta', 'Jawa Tengah', -7.556200, 110.806500, 19420, 5810, 2750, 'Stadion Manahan Surakarta', -7.555800, 110.806800, 6000, 'G. Merapi', 56.4],
    ['MER_SEMARANG', 'regional_150km', 'Banyumanik', 'Kel. Srondol Wetan', 'Kota Semarang', 'Jawa Tengah', -7.064200, 110.428500, 22180, 6540, 3120, 'Lapangan Pancasila Simpang Lima', -6.990400, 110.422900, 7500, 'G. Merapi', 64.5],

    ['FAR_BANJARMASIN', 'jauh_aman', 'Banjarmasin Tengah', 'Kel. Kertak Baru', 'Kota Banjarmasin', 'Kalimantan Selatan', -3.319400, 114.590800, 18420, 5420, 2610, 'Taman Siring 0 KM Banjarmasin', -3.321200, 114.594500, 5000, 'G. Ijen / Jawa', 528.0],
    ['FAR_PONTIANAK', 'jauh_aman', 'Pontianak Kota', 'Kel. Sungai Bangkong', 'Kota Pontianak', 'Kalimantan Barat', -0.026300, 109.342500, 24150, 6890, 3240, 'Taman Alun Kapuas Pontianak', -0.022100, 109.341100, 6000, 'G. Anak Krakatau', 685.0],
    ['FAR_BALIKPAPAN', 'jauh_aman', 'Balikpapan Kota', 'Kel. Klandasan Ulu', 'Kota Balikpapan', 'Kalimantan Timur', -1.267500, 116.828900, 21380, 6240, 2980, 'Lapangan Merdeka Balikpapan', -1.274200, 116.821500, 5500, 'G. Colo / Lokon', 460.0],
    ['FAR_PEKANBARU', 'jauh_aman', 'Pekanbaru Kota', 'Kel. Sukaramai', 'Kota Pekanbaru', 'Riau', 0.507100, 101.447800, 16750, 4910, 2180, 'Lapangan Kantor Gubernur Riau', 0.516200, 101.448100, 4500, 'G. Marapi', 188.0],
    ['FAR_PALANGKARAYA', 'jauh_aman', 'Pahandut', 'Kel. Langkai', 'Kota Palangka Raya', 'Kalimantan Tengah', -2.213600, 113.910800, 19600, 5750, 2490, 'Bundaran Besar Palangka Raya', -2.208900, 113.916500, 5000, 'G. Kelud / Jawa', 570.0],
    ['FAR_MERAUKE', 'jauh_aman', 'Merauke', 'Kel. Rimba Jaya', 'Kab. Merauke', 'Papua Selatan', -8.493200, 140.401800, 14280, 3960, 1840, 'Lapangan Mandala Merauke', -8.495500, 140.405200, 4200, 'G. Banda Api', 1080.0],
  ];
}

// Seed penduduk dummy dari Dukcapil/BPBD: wajib punya No WA, Email opsional (sebagian hanya WA)
// Format: [zone_code, nama_lengkap, nik_masked, no_wa, email_or_null, kategori_rentan, is_verified_live]
function default_citizens_seed(): array {
  return [
    // Warga Dekat Gunung Api (Merapi, Semeru, Awu, Ibu, Krakatau, Tangkuban Parahu, Gede, Lewotobi)
    ['MER_CANGKRINGAN', 'Bpk. Sugiyanto (Kadus Glagaharjo)', '340417••••0001', '6281227001001', 'sugiyanto.glagaharjo@desa.id', 'umum', 0],
    ['MER_CANGKRINGAN', 'Ibu Pariyem (Warga Lansia)', '340417••••0002', '6281227001002', null, 'lansia', 0],
    ['MER_DUKUN', 'Bpk. Ahmad Fauzi', '330806••••0011', '6281228002001', 'ahmad.krinjing@mail.id', 'umum', 0],
    ['MER_DUKUN', 'Ibu Siti Aminah', '330806••••0012', '6281228002002', null, 'ibu_hamil', 0],
    ['MER_SELO', 'Bpk. Slamet Widodo', '330901••••0021', '6281229003001', 'slamet.tlogolele@desa.id', 'umum', 0],
    ['MER_SELO', 'Ibu Tukinem', '330901••••0022', '6281229003002', null, 'lansia', 0],
    ['SMR_PRONOJIWO', 'Bpk. Hendra Kurniawan', '350802••••0031', '6281231004001', 'hendra.supiturang@mail.id', 'umum', 0],
    ['SMR_PRONOJIWO', 'Ibu Sulastri', '350802••••0032', '6281231004002', null, 'balita', 0],
    ['SMR_CANDIPURO', 'Bpk. Agus Santoso', '350803••••0041', '6281232005001', 'agus.sumberwuluh@mail.id', 'umum', 0],
    ['SMR_CANDIPURO', 'Ibu Rohmawati', '350803••••0042', '6281232005002', null, 'umum', 0],
    ['AWU_TAHUNA', 'Bpk. Markus Makagansa', '710317••••0051', '6281241006001', 'markus.tahuna@mail.id', 'umum', 0],
    ['AWU_TAHUNA', 'Ibu Esther Manoppo', '710317••••0052', '6281241006002', null, 'lansia', 0],
    ['AWU_TABUKAN', 'Bpk. Yohanis Takasihaeng', '710308••••0061', '6281242007001', null, 'umum', 0],
    ['AWU_TABUKAN', 'Ibu Naomi Dalope', '710308••••0062', '6281242007002', 'naomi.petta@mail.id', 'ibu_hamil', 0],
    ['IBU_GAMICI', 'Bpk. Ridwan Hi. Daud', '820103••••0071', '6281243008001', null, 'umum', 0],
    ['IBU_GAMICI', 'Ibu Nurhayati Soleman', '820103••••0072', '6281243008002', 'nurhayati.ibu@mail.id', 'balita', 0],
    ['KRA_RAJABASA', 'Bpk. Darmawan Saputra', '180116••••0081', '6281272009001', 'darmawan.canti@mail.id', 'umum', 0],
    ['KRA_RAJABASA', 'Ibu Kartini', '180116••••0082', '6281272009002', null, 'lansia', 0],
    ['TKP_LEMBANG', 'Bpk. Deden Suryana', '321701••••0091', '6281221010001', 'deden.cikole@mail.id', 'umum', 0],
    ['TKP_LEMBANG', 'Ibu Ai Rohaeti', '321701••••0092', '6281221010002', null, 'umum', 0],
    ['GED_CIPANAS', 'Bpk. Asep Saepudin', '320328••••0101', '6281222011001', 'asep.ciloto@mail.id', 'umum', 0],
    ['GED_CIPANAS', 'Ibu Lilis Suryani', '320328••••0102', '6281222011002', null, 'disabilitas', 0],
    ['LWT_WULANGGITANG', 'Bpk. Petrus Kleden', '530601••••0111', '6281237012001', 'petrus.dulipali@mail.id', 'umum', 0],
    ['LWT_WULANGGITANG', 'Ibu Maria Goreti', '530601••••0112', '6281237012002', null, 'lansia', 0],

    // Warga Zona Penyangga (10-50 km) & Regional (50-150 km)
    ['MER_MLATI', 'Bpk. Bambang Prasetyo', '340406••••0151', '6281227015001', 'bambang.mlati@mail.id', 'umum', 0],
    ['MER_MLATI', 'Ibu Sri Wahyuni', '340406••••0152', '6281227015002', null, 'umum', 0],
    ['MER_KLATEN', 'Bpk. Joko Susilo', '331024••••0161', '6281227016001', 'joko.klaten@mail.id', 'umum', 0],
    ['MER_KLATEN', 'Ibu Endang Lestari', '331024••••0162', '6281227016002', null, 'ibu_hamil', 0],
    ['MER_SOLO', 'Bpk. Eko Nugroho', '337205••••0171', '6281227017001', 'eko.manahan@mail.id', 'umum', 0],
    ['MER_SOLO', 'Ibu Ratna Dewi', '337205••••0172', '6281227017002', null, 'umum', 0],
    ['MER_SEMARANG', 'Bpk. Arif Budiman', '337411••••0181', '6281224018001', 'arif.banyumanik@mail.id', 'umum', 0],
    ['MER_SEMARANG', 'Ibu Wulandari', '337411••••0182', '6281224018002', null, 'umum', 0],

    // Warga Wilayah Jauh (>150 km — Menerima Kabar Geologi Tenang Tanpa Alarm agar bisa cek kerabat)
    ['FAR_BANJARMASIN', 'Bpk. Muhammad Rizky', '637105••••0201', '6281251013001', 'rizky.bjm@mail.id', 'umum', 0],
    ['FAR_BANJARMASIN', 'Ibu Norhayati', '637105••••0202', '6281251013002', null, 'umum', 0],
    ['FAR_PONTIANAK', 'Bpk. Hendri Wijaya', '617103••••0211', '6281252014001', 'hendri.ptk@mail.id', 'umum', 0],
    ['FAR_PONTIANAK', 'Ibu Sari Wulandari', '617103••••0212', '6281252014002', null, 'umum', 0],
    ['FAR_BALIKPAPAN', 'Bpk. Andi Pratama', '647105••••0221', '6281253015001', 'andi.bpn@mail.id', 'umum', 0],
    ['FAR_BALIKPAPAN', 'Ibu Dewi Anggraini', '647105••••0222', '6281253015002', null, 'umum', 0],
    ['FAR_PEKANBARU', 'Bpk. Roni Syahputra', '147102••••0231', '6281275016001', 'roni.pku@mail.id', 'umum', 0],
    ['FAR_PEKANBARU', 'Ibu Fitriani', '147102••••0232', '6281275016002', null, 'umum', 0],
    ['FAR_PALANGKARAYA', 'Bpk. Yudi Hartono', '627101••••0241', '6281254017001', null, 'umum', 0],
    ['FAR_PALANGKARAYA', 'Ibu Ningsih', '627101••••0242', '6281254017002', 'ningsih.plk@mail.id', 'umum', 0],
    ['FAR_MERAUKE', 'Bpk. Lukas Gebze', '930101••••0251', '6281248018001', 'lukas.merauke@mail.id', 'umum', 0],
    ['FAR_MERAUKE', 'Ibu Yohana Ndiken', '930101••••0252', '6281248018002', null, 'umum', 0],
  ];
}

function ensure_population_zones_table(?mysqli $db): bool {
  if (!$db) return false;
  try {
    $db->query("
      CREATE TABLE IF NOT EXISTS population_zones (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        zone_code VARCHAR(40) NOT NULL UNIQUE,
        zone_category VARCHAR(30) NOT NULL DEFAULT 'dekat_gunung',
        kecamatan VARCHAR(100) NOT NULL,
        desa VARCHAR(100) NOT NULL,
        kab_kota VARCHAR(100) NOT NULL,
        provinsi VARCHAR(80) NOT NULL,
        latitude DECIMAL(10,6) NOT NULL,
        longitude DECIMAL(10,6) NOT NULL,
        total_penduduk INT UNSIGNED NOT NULL DEFAULT 0,
        jumlah_kk INT UNSIGNED NOT NULL DEFAULT 0,
        kelompok_rentan INT UNSIGNED NOT NULL DEFAULT 0,
        titik_kumpul_resmi VARCHAR(160) NOT NULL,
        titik_kumpul_lat DECIMAL(10,6) NOT NULL,
        titik_kumpul_lng DECIMAL(10,6) NOT NULL,
        kapasitas_pengungsi INT UNSIGNED NOT NULL DEFAULT 1000,
        gunung_referensi VARCHAR(100) NOT NULL,
        jarak_gunung_km DECIMAL(7,1) NOT NULL DEFAULT 0.0,
        INDEX idx_pop_cat (zone_category),
        INDEX idx_pop_volcano (gunung_referensi)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $cntRes = $db->query('SELECT COUNT(*) AS c FROM population_zones');
    $cnt = $cntRes ? (int)($cntRes->fetch_assoc()['c'] ?? 0) : 0;
    if ($cnt === 0) {
      $stmt = $db->prepare('
        INSERT IGNORE INTO population_zones
          (zone_code, zone_category, kecamatan, desa, kab_kota, provinsi, latitude, longitude,
           total_penduduk, jumlah_kk, kelompok_rentan, titik_kumpul_resmi, titik_kumpul_lat,
           titik_kumpul_lng, kapasitas_pengungsi, gunung_referensi, jarak_gunung_km)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ');
      foreach (default_population_zones_seed() as $row) {
        $stmt->bind_param(
          'ssssssddiiisddisd',
          $row[0], $row[1], $row[2], $row[3], $row[4], $row[5], $row[6], $row[7],
          $row[8], $row[9], $row[10], $row[11], $row[12], $row[13], $row[14], $row[15], $row[16]
        );
        $stmt->execute();
      }
    }
    return true;
  } catch (Throwable $e) {
    return false;
  }
}

function ensure_citizens_registry_table(?mysqli $db): bool {
  if (!$db || !ensure_population_zones_table($db)) return false;
  try {
    $db->query("
      CREATE TABLE IF NOT EXISTS citizens_registry (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        zone_id INT UNSIGNED NOT NULL,
        nama_lengkap VARCHAR(120) NOT NULL,
        nik_masked VARCHAR(24) NULL,
        no_wa VARCHAR(25) NOT NULL,
        email VARCHAR(140) NULL,
        kategori_rentan VARCHAR(30) NOT NULL DEFAULT 'umum',
        is_verified_live TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_citizens_zone
          FOREIGN KEY (zone_id) REFERENCES population_zones(id) ON DELETE CASCADE,
        INDEX idx_citizen_zone (zone_id),
        INDEX idx_citizen_live (is_verified_live, is_active),
        INDEX idx_citizen_wa (no_wa)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $cntRes = $db->query('SELECT COUNT(*) AS c FROM citizens_registry');
    $cnt = $cntRes ? (int)($cntRes->fetch_assoc()['c'] ?? 0) : 0;
    if ($cnt === 0) {
      $zoneMap = [];
      $zr = $db->query('SELECT id, zone_code FROM population_zones');
      if ($zr) {
        while ($row = $zr->fetch_assoc()) {
          $zoneMap[$row['zone_code']] = (int)$row['id'];
        }
      }
      $stmt = $db->prepare('
        INSERT INTO citizens_registry
          (zone_id, nama_lengkap, nik_masked, no_wa, email, kategori_rentan, is_verified_live, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
      ');
      foreach (default_citizens_seed() as $c) {
        $zid = $zoneMap[$c[0]] ?? 0;
        if ($zid <= 0) continue;
        $emailVal = $c[4];
        $liveVal = (int)$c[6];
        $stmt->bind_param('isssssi', $zid, $c[1], $c[2], $c[3], $emailVal, $c[5], $liveVal);
        $stmt->execute();
      }
    }
    return true;
  } catch (Throwable $e) {
    return false;
  }
}

function get_all_population_zones(?mysqli $db): array {
  if ($db && ensure_population_zones_table($db)) {
    $rows = [];
    $res = $db->query('SELECT * FROM population_zones ORDER BY zone_category ASC, jarak_gunung_km ASC');
    if ($res) {
      while ($r = $res->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['latitude'] = (float)$r['latitude'];
        $r['longitude'] = (float)$r['longitude'];
        $r['total_penduduk'] = (int)$r['total_penduduk'];
        $r['jumlah_kk'] = (int)$r['jumlah_kk'];
        $r['kelompok_rentan'] = (int)$r['kelompok_rentan'];
        $r['titik_kumpul_lat'] = (float)$r['titik_kumpul_lat'];
        $r['titik_kumpul_lng'] = (float)$r['titik_kumpul_lng'];
        $r['kapasitas_pengungsi'] = (int)$r['kapasitas_pengungsi'];
        $r['jarak_gunung_km'] = (float)$r['jarak_gunung_km'];
        $rows[] = $r;
      }
      return $rows;
    }
  }
  $fallback = [];
  foreach (default_population_zones_seed() as $idx => $r) {
    $fallback[] = [
      'id' => $idx + 1, 'zone_code' => $r[0], 'zone_category' => $r[1],
      'kecamatan' => $r[2], 'desa' => $r[3], 'kab_kota' => $r[4], 'provinsi' => $r[5],
      'latitude' => $r[6], 'longitude' => $r[7], 'total_penduduk' => $r[8],
      'jumlah_kk' => $r[9], 'kelompok_rentan' => $r[10], 'titik_kumpul_resmi' => $r[11],
      'titik_kumpul_lat' => $r[12], 'titik_kumpul_lng' => $r[13],
      'kapasitas_pengungsi' => $r[14], 'gunung_referensi' => $r[15], 'jarak_gunung_km' => $r[16],
    ];
  }
  return $fallback;
}

function get_all_citizens(?mysqli $db, string $category = 'all', int $zoneId = 0, string $search = ''): array {
  if (!$db || !ensure_citizens_registry_table($db)) return [];
  $sql = "
    SELECT c.id, c.zone_id, c.nama_lengkap, c.nik_masked, c.no_wa, c.email,
           c.kategori_rentan, c.is_verified_live, c.is_active, c.created_at,
           z.zone_code, z.zone_category, z.kecamatan, z.desa, z.kab_kota, z.provinsi,
           z.latitude, z.longitude, z.titik_kumpul_resmi, z.titik_kumpul_lat, z.titik_kumpul_lng,
           z.gunung_referensi, z.jarak_gunung_km
    FROM citizens_registry c
    INNER JOIN population_zones z ON z.id = c.zone_id
    WHERE c.is_active = 1
  ";
  if ($category === 'dekat_gunung') {
    $sql .= " AND z.zone_category IN ('dekat_gunung', 'penyangga_50km', 'regional_150km')";
  } elseif ($category === 'jauh_aman') {
    $sql .= " AND z.zone_category = 'jauh_aman'";
  } elseif ($category === 'live_only') {
    $sql .= " AND c.is_verified_live = 1";
  }
  if ($zoneId > 0) {
    $sql .= " AND c.zone_id = " . (int)$zoneId;
  }
  if ($search !== '') {
    $qEsc = $db->real_escape_string($search);
    $sql .= " AND (c.nama_lengkap LIKE '%{$qEsc}%' OR c.no_wa LIKE '%{$qEsc}%' OR z.kecamatan LIKE '%{$qEsc}%' OR z.desa LIKE '%{$qEsc}%' OR z.gunung_referensi LIKE '%{$qEsc}%')";
  }
  $sql .= " ORDER BY c.is_verified_live DESC, z.zone_category ASC, z.kecamatan ASC, c.id ASC";

  $rows = [];
  $res = $db->query($sql);
  if ($res) {
    while ($r = $res->fetch_assoc()) {
      $r['id'] = (int)$r['id'];
      $r['zone_id'] = (int)$r['zone_id'];
      $r['latitude'] = (float)$r['latitude'];
      $r['longitude'] = (float)$r['longitude'];
      $r['titik_kumpul_lat'] = (float)$r['titik_kumpul_lat'];
      $r['titik_kumpul_lng'] = (float)$r['titik_kumpul_lng'];
      $r['jarak_gunung_km'] = (float)$r['jarak_gunung_km'];
      $r['is_verified_live'] = (int)$r['is_verified_live'] === 1;
      $r['is_active'] = (int)$r['is_active'] === 1;
      $r['has_email'] = !empty($r['email']);
      $rows[] = $r;
    }
  }
  return $rows;
}

function find_population_zones_for_volcano(?mysqli $db, string $volcanoName): array {
  $all = get_all_population_zones($db);
  $clean = strtolower(preg_replace('/^(g\.|gunung)\s*/i', '', trim($volcanoName)));
  if ($clean === '') return [];
  $matched = [];
  foreach ($all as $z) {
    if ($z['zone_category'] !== 'dekat_gunung') continue;
    $ref = strtolower((string)$z['gunung_referensi']);
    if (str_contains($ref, $clean) || str_contains($clean, preg_replace('/^(g\.|gunung)\s*/i', '', $ref))) {
      $matched[] = $z;
    }
  }
  return $matched;
}

function find_nearest_population_zone(?mysqli $db, float $lat, float $lng, float $maxKm = 45.0): ?array {
  $all = get_all_population_zones($db);
  $best = null;
  $bestDist = 99999.0;
  foreach ($all as $z) {
    $d = haversine_km($lat, $lng, (float)$z['latitude'], (float)$z['longitude']);
    if ($d < $bestDist) {
      $bestDist = $d;
      $best = $z;
      $best['distance_from_user_km'] = round($d, 1);
    }
  }
  return ($best && $bestDist <= $maxKm) ? $best : null;
}

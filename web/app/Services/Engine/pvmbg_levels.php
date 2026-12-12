<?php
declare(strict_types=1);

// Definisi resmi 4 Tingkat Aktivitas Gunung Api PVMBG beserta diferensiasi
// warna strobe layar, pola bunyi, keterangan, solusi aksi, dan ritme pengiriman.

function pvmbg_all_levels(): array {
  return [
    1 => [
      'level' => 1,
      'code' => 'NORMAL',
      'label' => 'Level I (Normal)',
      'short_label' => 'Normal · Lv I',
      'color_hex' => '#16A34A',
      'bg_soft' => '#ECFDF3',
      'strobe_mode' => 'calm_static',
      'strobe_label' => 'Kartu Hijau Tenang (Tanpa Kedip)',
      'sound_key' => 'normal',
      'sound_label' => 'Hening (Tanpa Alarm — Pesan WA/Email Harian)',
      'delivery_cadence' => 'Pesan WA & Email harian berisi informasi dasar gunung api di sekitar radius Anda agar tenang (tanpa alarm).',
      'official_description' => 'Aktivitas vulkanik stabil tanpa perubahan signifikan.',
      'headline' => 'Kondisi Terpantau Stabil — Tetap Tenang Beraktivitas',
      'solution_summary' => 'Tidak ada ancaman erupsi signifikan. Pantau ringkasan harian resmi PVMBG dan jaga kesiapan dasar keluarga.',
      'solutions' => [
        'Aktivitas gunung api berada pada batas dasar normal; masyarakat dapat beraktivitas sehari-hari dengan tenang.',
        'Tetap kenali lokasi titik kumpul terdekat dan simpan nomor darurat nasional (115 SAR, 117 BNPB, 119 Medis).',
        'Periksa masa berlaku obat rutin, baterai senter, dan dokumen penting dalam Tas Siaga Keluarga setiap bulan.',
      ],
      'radius_guidance' => 'Ikuti batas kawasan wisata/taman nasional standar; hindari mendekati bibir kawah aktif secara langsung.',
    ],
    2 => [
      'level' => 2,
      'code' => 'WASPADA',
      'label' => 'Level II (Waspada)',
      'short_label' => 'Waspada · Lv II',
      'color_hex' => '#D97706',
      'bg_soft' => '#FFFBEB',
      'strobe_mode' => 'slow_amber',
      'strobe_label' => 'Aksen Kuning-Amber Lembut (Tanpa Silau)',
      'sound_key' => 'waspada',
      'sound_label' => 'Nada Halus Tempo Pelan (Tenang & Tidak Berisik)',
      'delivery_cadence' => 'Notifikasi tenang + WA & Email saat ada peningkatan aktivitas menuju Level II.',
      'official_description' => 'Mulai ada peningkatan aktivitas; ancaman terbatas di sekitar pusat erupsi/kawah.',
      'headline' => 'Peningkatan Aktivitas Terdeteksi — Siapkan Kesiapsiagaan Awal',
      'solution_summary' => 'Jauhi radius larangan sekitar kawah (2–3 km), siapkan masker N95 & Tas Siaga 72 Jam, dan pantau pembaruan PVMBG.',
      'solutions' => [
        'Larangan mendaki atau beraktivitas dalam radius rekomendasi PVMBG di sekitar pusat kawah aktif.',
        'Siapkan masker N95/medis, kacamata pelindung debu, air bersih tertutup, dan Tas Siaga 72 Jam di tempat mudah dijangkau.',
        'Pastikan seluruh anggota keluarga mengetahui titik kumpul aman dan rute keluar kawasan lereng.',
      ],
      'radius_guidance' => 'Kosongkan radius 2–3 km dari pusat kawah (atau sesuai rekomendasi VAR terbaru PVMBG).',
    ],
    3 => [
      'level' => 3,
      'code' => 'SIAGA',
      'label' => 'Level III (Siaga)',
      'short_label' => 'Siaga · Lv III',
      'color_hex' => '#EA580C',
      'bg_soft' => '#FFF7ED',
      'strobe_mode' => 'fast_orange',
      'strobe_label' => 'Strobe Oranye Terukur + LED Kamera Pelan',
      'sound_key' => 'siaga',
      'sound_label' => 'Alarm Hi-Lo Terkontrol (Lebih Tenang)',
      'delivery_cadence' => 'Alarm terkontrol + Form Konfirmasi di Notifikasi + WA Fonnte & Email.',
      'official_description' => 'Peningkatan aktivitas semakin nyata; potensi erupsi mengancam sekitar pusat erupsi atau dapat terjadi erupsi besar dalam kurun sekitar dua minggu.',
      'headline' => 'Status SIAGA — Siapkan Tas Siaga & Jalur Evakuasi',
      'solution_summary' => 'Kumpulkan dokumen penting & barang berharga di satu tas siaga, siapkan perlengkapan 72 jam & rute posko, prioritaskan kelompok rentan.',
      'solutions' => [
        'Kumpulkan dokumen penting (KTP, KK, akta, ijazah) dan barang berharga di satu tas yang sama di dekat pintu agar mudah langsung dibawa sewaktu-waktu.',
        'Siapkan perlengkapan 72 jam: masker N95/medis, kacamata pelindung abu, obat rutin, air minum, pakaian ganti, senter, dan powerbank terisi penuh.',
        'Pastikan kendaraan terisi bahan bakar cukup, sepakati rute menuju posko aman bersama keluarga, dan jauhi lembah sungai berhulu puncak saat hujan.',
      ],
      'radius_guidance' => 'Siapkan evakuasi dini untuk radius ≤10 km dan kelompok rentan; jauhi alur sungai berhulu kawah.',
    ],
    4 => [
      'level' => 4,
      'code' => 'AWAS',
      'label' => 'Level IV (Awas)',
      'short_label' => 'Awas · Lv IV',
      'color_hex' => '#DC2626',
      'bg_soft' => '#FEF2F2',
      'strobe_mode' => 'critical_red_sos',
      'strobe_label' => 'Full-Screen Flashlight Merah–Putih 100% + LED SOS',
      'sound_key' => 'awas',
      'sound_label' => 'Sirine Intensitas Maksimal (Berisik, Tanpa Suara Orang)',
      'delivery_cadence' => 'Alarm berisik intensitas maksimal + Konfirmasi Selamat/Bantuan + Tim SAR 3-Fase + WA & Email.',
      'official_description' => 'Tingkat tertinggi; erupsi utama sedang berlangsung atau berpotensi besar terjadi dalam waktu dekat (sekitar 24 jam) dan mengancam permukiman.',
      'headline' => 'DARURAT LEVEL IV (AWAS) — EVAKUASI SEGERA KELUAR ZONA BAHAYA!',
      'solution_summary' => 'Segera evakuasi keluar zona KRB/permukiman terancam sekarang juga, gunakan rute aman, lalu konfirmasi status Anda di formulir keselamatan.',
      'solutions' => [
        'EVAKUASI SEGERA keluar dari radius bahaya (≥7–10 km atau sesuai instruksi PVMBG/BPBD) tanpa menunda membawa barang berat.',
        'Lindungi pernapasan dengan masker N95/kain basah, gunakan helm/pelindung kepala dari lontaran material, dan jauhi lembah sungai.',
        'Setelah mencapai titik aman, segera tekan "Saya Selamat" pada form konfirmasi; jika terjebak atau melihat korban, kirim laporan agar Tim SAR langsung menuju koordinat GPS Anda.',
      ],
      'radius_guidance' => 'KOSONGKAN SEGERA seluruh zona merah KRB (≥7–10 km) dan sektor sektoral guguran awan panas.',
    ],
  ];
}

function pvmbg_level_profile(int $level): array {
  $all = pvmbg_all_levels();
  $clamped = max(1, min(4, $level));
  return $all[$clamped];
}

function pvmbg_infer_level_from_hazard(array $item): int {
  $type = (string)($item['type'] ?? 'volcano');
  if ($type === 'volcano') {
    if (isset($item['level_num'])) {
      return max(1, min(4, (int)$item['level_num']));
    }
    $st = strtolower((string)($item['status'] ?? ''));
    if (str_contains($st, 'awas') || str_contains($st, 'iv')) return 4;
    if (str_contains($st, 'siaga') || str_contains($st, 'iii')) return 3;
    if (str_contains($st, 'waspada') || str_contains($st, 'ii')) return 2;
    return 1;
  }
  if ($type === 'earthquake') {
    $mag = (float)($item['mag'] ?? 0);
    if (!empty($item['tsunami_potential']) || $mag >= 6.5) return 4;
    if ($mag >= 5.5) return 3;
    if ($mag >= 4.5) return 2;
    return 1;
  }
  if ($type === 'tsunami') {
    $st = strtolower((string)($item['status'] ?? ''));
    return str_contains($st, 'awas') ? 4 : 3;
  }
  if ($type === 'ground_movement') {
    $sus = strtolower((string)($item['susceptibility'] ?? $item['status'] ?? ''));
    if (str_contains($sus, 'tinggi')) return 3;
    if (str_contains($sus, 'menengah')) return 2;
    return 1;
  }
  return 1;
}

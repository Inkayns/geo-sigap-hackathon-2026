@extends('layouts.app')

@section('content')
  <header class="lp-header">
    <div class="lp-header-inner">
      <div class="lp-brands">
        <a href="#beranda" class="lp-brand-main">
          <span class="lp-logo-circle">
            <img src="assets/logo-mark.svg" alt="GEO-SIGAP AI">
          </span>
          <span class="lp-brand-copy">
            <strong>GEO-SIGAP AI</strong>
            <small>Geological Intelligence Platform</small>
          </span>
        </a>

        <span class="lp-brand-divider" aria-hidden="true"></span>

        <div class="lp-brand-pvmbg">
          <img src="assets/logo-pvmbg.png" alt="PVMBG Badan Geologi Kementerian ESDM" class="lp-pvmbg-logo">
        </div>
      </div>

      <nav class="lp-nav" id="lp-nav">
        <a href="#beranda" class="active" data-sec="beranda">
          <svg class="nav-svg" viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>
          <span>Beranda</span>
        </a>
        <a href="#team" data-sec="team">
          <svg class="nav-svg" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9.5" r="2.5"/><path d="M15.5 14.5c2 .4 3.8 1.8 4.5 4.5"/></svg>
          <span>Team</span>
        </a>
        <a href="#pantau" data-sec="pantau">
          <svg class="nav-svg" viewBox="0 0 24 24"><polyline points="2 12 6.5 12 9.5 5 14 19 17 12 22 12"/></svg>
          <span>Pantau</span>
        </a>
        <a href="#uji-sistem" data-sec="uji-sistem">
          <svg class="nav-svg" viewBox="0 0 24 24"><path d="M9 3h6M10 3v6l-4.8 9.2A1.5 1.5 0 0 0 6.6 20.5h10.8a1.5 1.5 0 0 0 1.4-2.3L14 9V3"/><path d="M7.8 14.5h8.4"/></svg>
          <span>Uji Sistem</span>
        </a>
      </nav>

      <div class="lp-actions">
        <input type="checkbox" id="sound-enabled" checked hidden>
        <button type="button" class="sound-pill" id="btn-open-notif-form" title="Pusat Notifikasi Peringatan" style="cursor:pointer;font-family:inherit;background:#fff;border:1px solid #cbd5e1;color:#0f2d5c;position:relative">
          <svg class="nav-svg" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span>Notifikasi</span>
          <span id="notif-badge-count" class="is-hidden" style="background:#dc2626;color:#fff;font-size:10px;font-weight:800;border-radius:99px;padding:1px 6px;margin-left:2px">0</span>
        </button>
        <a href="{{ route('admin.panel') }}" class="lp-login-btn" style="text-decoration:none" title="Masuk ke Portal Administrator">
          <svg class="nav-svg" viewBox="0 0 24 24" style="width:16px;height:16px"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
          <span>Admin Vault</span>
        </a>
      </div>
    </div>
  </header>

  <main>
    <section id="beranda" class="lp-hero">
      <div class="lp-hero-bg" aria-hidden="true"></div>
      <div class="lp-container lp-hero-content">
        <div class="lp-hero-left">
          <div class="lp-pill-eyebrow">Platform Informasi Kebencanaan Geologi</div>
          <h1 class="lp-hero-title">GEO-SIGAP AI</h1>
          <p class="lp-hero-subtitle">
            Pemantauan aktivitas gunung api, peringatan dini berbasis database kependudukan, dan konfirmasi keselamatan masyarakat berbasis data resmi PVMBG.
          </p>
          <div class="lp-hero-cta">
            <a href="#pantau" class="lp-btn-primary">
              <svg class="nav-svg" viewBox="0 0 24 24" style="width:18px;height:18px"><polyline points="2 12 6.5 12 9.5 5 14 19 17 12 22 12"/></svg>
              <span>Pantau Sekarang</span>
            </a>
            <a href="#cara-penggunaan" class="lp-btn-outline">
              <svg class="nav-svg" viewBox="0 0 24 24" style="width:18px;height:18px"><circle cx="12" cy="12" r="9"/><polygon points="10 8.5 16 12 10 15.5" fill="currentColor" stroke="none"/></svg>
              <span>Cara Penggunaan</span>
            </a>
          </div>
        </div>

        <div class="lp-level-strip">
          <div class="lp-lvl-card lv1">
            <span class="lp-lvl-ico" style="background:#16a34a">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19l6-10h4l6 10z"/><path d="M12 6V4"/></svg>
            </span>
            <div>
              <strong style="color:#15803d">Level I – Normal</strong>
              <p>Aktivitas stabil tanpa perubahan signifikan.</p>
            </div>
          </div>

          <div class="lp-lvl-card lv2">
            <span class="lp-lvl-ico" style="background:#eab308">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19l6-10h4l6 10z"/><path d="M12 6.5V4M9.5 7L8.5 5.5M14.5 7l1-1.5"/></svg>
            </span>
            <div>
              <strong style="color:#b45309">Level II – Waspada</strong>
              <p>Mulai ada peningkatan aktivitas.</p>
            </div>
          </div>

          <div class="lp-lvl-card lv3">
            <span class="lp-lvl-ico" style="background:#f97316">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19l6-10h4l6 10z"/><path d="M12 6.5V3.5M9 7L7.5 4.8M15 7l1.5-2.2"/></svg>
            </span>
            <div>
              <strong style="color:#c2410c">Level III – Siaga</strong>
              <p>Peningkatan aktivitas semakin nyata.</p>
            </div>
          </div>

          <div class="lp-lvl-card lv4">
            <span class="lp-lvl-ico" style="background:#ef4444">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19l6-10h4l6 10z"/><path d="M12 6V2.5M8.5 6.8L6.5 4M15.5 6.8L17.5 4M10 12.5l2 2 2-2"/></svg>
            </span>
            <div>
              <strong style="color:#b91c1c">Level IV – Awas</strong>
              <p>Erupsi utama berlangsung atau berpotensi besar terjadi.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="lp-highlights-bar">
        <div class="lp-container lp-highlights-grid">
          <div class="lp-hl-item">
            <span class="lp-hl-icon">
              <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#1d63dc" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/><path d="M12 2C8.1 2 5 5.1 5 9c0 4.5 7 11 7 11s7-6.5 7-11c0-3.9-3.1-7-7-7z"/><path d="M4 20l4-1.5 4 1.5 4-1.5 4 1.5"/></svg>
            </span>
            <div>
              <b>Pantau Aktivitas</b>
              <p>Informasi terkini 69 gunung api Indonesia berdasarkan data live PVMBG.</p>
            </div>
          </div>

          <div class="lp-hl-item">
            <span class="lp-hl-icon">
              <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#1d63dc" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M10.3 20a2 2 0 0 0 3.4 0"/></svg>
            </span>
            <div>
              <b>Notifikasi Peringatan</b>
              <p>Push otomatis WA &amp; Email dari database kependudukan tanpa instal aplikasi.</p>
            </div>
          </div>

          <div class="lp-hl-item">
            <span class="lp-hl-icon">
              <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#1d63dc" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M3.5 18.5c.6-3 2.7-4.5 5.5-4.5s4.9 1.5 5.5 4.5"/><circle cx="17.5" cy="16.5" r="4" fill="#1d63dc" stroke="none"/><path d="M15.8 16.5l1.1 1.2 2.4-2.4" stroke="#fff" stroke-width="1.8"/></svg>
            </span>
            <div>
              <b>Konfirmasi Keselamatan</b>
              <p>Laporkan kondisi Anda &amp; warga sekitar langsung terhubung ke Tim SAR.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="team" class="lp-section lp-section-alt">
      <div class="lp-container">
        <div class="lp-sec-head center">
          <span class="lp-sec-badge">TIM GEO-SIGAP · MAGMA API HACKATHON 2026</span>
          <h2>Tim Pengembang</h2>
          <p>Kolaborasi pengembangan sistem peringatan dini geologi berbasis Laravel, MAGMA Open API v2, dan database kependudukan.</p>
        </div>

        <div class="lp-team-grid">
          <article class="lp-team-card">
            <div class="lp-avatar-ring">
              <img src="assets/team-1.jpg?v=2" onerror="this.onerror=null;this.src='assets/team-avatar-1.svg'" alt="Erick Yusiandra">
            </div>
            <h3>Erick Yusiandra</h3>
            <span class="lp-team-role">Ketua Tim · System Architect &amp; Laravel Backend</span>
            <p>Merancang arsitektur Zero-Client-Secret Vault AES-256-GCM, integrasi MAGMA Open API v2, dan mesin broadcast kependudukan SQL.</p>
          </article>

          <article class="lp-team-card">
            <div class="lp-avatar-ring">
              <img src="assets/team-2.jpg?v=3" onerror="this.onerror=null;this.src='assets/team-avatar-2.svg'" alt="Indra Prasetyo">
            </div>
            <h3>Indra Prasetyo</h3>
            <span class="lp-team-role">Anggota Tim · Geospatial &amp; Evacuation Engineer</span>
            <p>Mengembangkan pemetaan satelit nasional, kalkulasi segmentasi 4 zona jarak, dan rute titik kumpul kecamatan.</p>
          </article>

          <article class="lp-team-card">
            <div class="lp-avatar-ring">
              <img src="assets/team-3.jpg?v=4" onerror="this.onerror=null;this.src='assets/team-avatar-3.svg'" alt="Ruki Rizal Nul Fikri">
            </div>
            <h3>Ruki Rizal Nul Fikri</h3>
            <span class="lp-team-role">Anggota Tim · UI/UX &amp; Mobile Alert Engineer</span>
            <p>Membangun antarmuka publik responsif, aplikasi pendukung alarm 4 level PVMBG, serta sistem eskalasi koordinat Tim SAR 3-fase.</p>
          </article>
        </div>
      </div>
    </section>

    <section id="pantau" class="lp-section">
      <div class="lp-container">
        <div class="lp-sec-head split">
          <div>
            <span class="lp-sec-badge">PEMANTAUAN REAL-TIME · MAGMA OPEN API v2</span>
            <h2>Pantau Gunung Api Indonesia</h2>
            <p>Peta satelit nasional dan daftar 69 gunung api Indonesia terfilter berdasarkan tingkat aktivitas resmi PVMBG.</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <span class="pill-status green" id="source-pill">● Data Resmi MAGMA PVMBG</span>
            <button type="button" class="btn light small" id="btn-gps-locate">📍 Lokasi Saya</button>
            <button type="button" class="btn secondary small" id="btn-refresh-magma">↻ Perbarui Live</button>
          </div>
        </div>

        <section class="card" id="user-area-banner" style="margin-bottom:16px;border-left:5px solid #16a34a">
          <div class="card-body area-banner-grid">
            <div class="area-banner-main">
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px">
                <span class="level4-pill" id="user-area-level-pill" style="background:#16a34a">Memeriksa Wilayah...</span>
                <strong id="user-area-title" style="font-size:15px;color:var(--navy-dark)">Bandar Lampung, Lampung</strong>
              </div>
              <p id="user-area-nearest" style="margin:0 0 6px;font-size:12.5px;color:#334155">Menganalisis jarak ke 69 gunung api aktif Indonesia...</p>
              <div id="user-area-advice" style="font-size:12px;background:#ecfdf3;color:#14532d;padding:9px 11px;border-radius:9px">
                Kondisi normal tidak membunyikan alarm. Ringkasan harian gunung radius 150 km dikirim otomatis ke WA warga terdaftar di SQL.
              </div>
            </div>
            <div class="area-banner-controls">
              <div class="area-preset-row">
                <select id="city-preset-select" class="inline-select">
                  <option value="-5.4292,105.2610,Bandar Lampung, Lampung">Bandar Lampung (G. Krakatau · 77 km)</option>
                  <option value="-7.6012,110.4578,Kec. Cangkringan, Sleman">Kec. Cangkringan (Dekat G. Merapi · 6 km)</option>
                  <option value="-8.1885,112.9524,Kec. Pronojiwo, Lumajang">Kec. Pronojiwo (Dekat G. Semeru · 10 km)</option>
                  <option value="3.6124,125.4892,Kec. Tahuna, Sangihe">Kec. Tahuna (Dekat G. Awu · 7 km)</option>
                  <option value="-6.7845,107.6412,Kec. Lembang, Bandung Barat">Kec. Lembang (Dekat G. Tangkuban Parahu · 5 km)</option>
                  <option value="-3.3194,114.5908,Kec. Banjarmasin Tengah, Kalsel">Banjarmasin (Zona Jauh · &gt;500 km)</option>
                  <option value="-0.0263,109.3425,Kec. Pontianak Kota, Kalbar">Pontianak (Zona Jauh · &gt;680 km)</option>
                  <option value="-1.2675,116.8289,Kec. Balikpapan Kota, Kaltim">Balikpapan (Zona Jauh · &gt;460 km)</option>
                  <option value="-8.4932,140.4018,Kec. Merauke, Papua Selatan">Merauke (Zona Jauh · &gt;1.000 km)</option>
                </select>
                <button type="button" class="btn small" id="btn-calc-route">Cek Wilayah</button>
              </div>
              <div id="myloc-pvmbg-box" class="myloc-box" style="margin-top:0">
                <b>Status Geospasial PVMBG</b>
                <p style="margin:2px 0 0">Memeriksa titik koordinat Anda di server MAGMA...</p>
              </div>
            </div>
          </div>
        </section>

        <div class="grid cols-main">
          <section class="card">
            <div class="section-title">
              <div>
                <h2>Peta Sebaran Gunung Api Indonesia (Nasional)</h2>
                <small style="color:var(--muted)">Tampilan satelit nasional 69 gunung api aktif Indonesia dari data resmi MAGMA PVMBG</small>
              </div>
              <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                <select id="basemap-select" class="inline-select" aria-label="Pilih Peta Dasar">
                  <option value="satellite" selected>Peta Dasar: Satelit (Esri)</option>
                  <option value="big_rbi">Peta Dasar: RBI Indonesia (BIG)</option>
                  <option value="topo">Peta Dasar: Topografi Relief</option>
                </select>
                <button type="button" class="btn small" id="btn-fit-indonesia">Tampilan Nasional</button>
              </div>
            </div>
            <div class="card-body">
              <div id="main-map" class="map-box magma-geo-canvas" style="height:460px"></div>
              <div class="radius-strip" style="margin-top:12px">
                <div class="radius-box blue"><span>Lokasi Aktif</span><strong id="evac-loc-summary" style="font-size:13px">Bandar Lampung</strong></div>
                <div class="radius-box red"><span>Tingkat Risiko</span><strong id="evac-risk-val">—</strong></div>
                <div class="radius-box green"><span>Titik Kumpul Kecamatan</span><strong id="evac-target-val" style="font-size:13px">—</strong></div>
                <div class="radius-box amber"><span>Estimasi Evakuasi</span><strong id="evac-eta-val">—</strong></div>
              </div>
            </div>
          </section>

          <section class="card">
            <div class="section-title">
              <div>
                <h2>Daftar Gunung Api</h2>
                <small style="color:var(--muted)">Klik gunung untuk mengarahkan peta ke lokasi gunung</small>
              </div>
              <span class="tag blue" id="hazard-total-tag">69 gunung</span>
            </div>
            <div class="card-body">
              <div style="margin-bottom:8px">
                <input id="global-search" placeholder="Cari nama gunung, kode, atau provinsi (Merapi, Semeru, Awu...)" style="width:100%;padding:8px 11px;border:1px solid #cbd5e1;border-radius:9px;font-size:12.5px">
              </div>
              <div class="tab-pills level-filter-pills" id="volcano-level-tabs">
                <button type="button" class="active" data-lvl="0">Semua (<span id="lf-cnt-all">0</span>)</button>
                <button type="button" class="lf-lv4" data-lvl="4">Awas (<span id="lf-cnt-4">0</span>)</button>
                <button type="button" class="lf-lv3" data-lvl="3">Siaga (<span id="lf-cnt-3">0</span>)</button>
                <button type="button" class="lf-lv2" data-lvl="2">Waspada (<span id="lf-cnt-2">0</span>)</button>
                <button type="button" class="lf-lv1" data-lvl="1">Normal (<span id="lf-cnt-1">0</span>)</button>
              </div>
              <div id="hazard-cards-list" class="compact-hazard-list" style="max-height:440px"></div>
            </div>
          </section>
        </div>
      </div>
    </section>

    <section id="cara-penggunaan" class="lp-section lp-section-alt">
      <div class="lp-container">
        <div class="lp-sec-head center">
          <span class="lp-sec-badge">ALUR KERJA ZERO-INSTALL</span>
          <h2>Cara Penggunaan Sistem</h2>
          <p>Masyarakat tidak perlu repot menginstal aplikasi atau membuka website — peringatan dini dikirim otomatis melalui database kependudukan pemerintah.</p>
        </div>

        <div class="lp-steps-grid">
          <article class="lp-step-card">
            <span class="lp-step-num">01</span>
            <h3>Data Kependudukan SQL</h3>
            <p>Pemerintah desa/BPBD memasukkan data warga per desa &amp; kecamatan (minimal nomor WhatsApp, email opsional) ke tabel SQL <code>citizens_registry</code>.</p>
          </article>
          <article class="lp-step-card">
            <span class="lp-step-num">02</span>
            <h3>Pantauan Live MAGMA API</h3>
            <p>Server Laravel BFF terenkripsi AES-256-GCM mengambil status 69 gunung api resmi PVMBG secara berkala dengan kebijakan aman 1x login per jam.</p>
          </article>
          <article class="lp-step-card">
            <span class="lp-step-num">03</span>
            <h3>Segmentasi 4 Zona Jarak</h3>
            <p>Warga ≤10 km menerima peringatan darurat + rute posko; 10–50 km peringatan zona abu/lahar; 50–150 km pembaruan regional; &gt;150 km kabar geologi tenang.</p>
          </article>
          <article class="lp-step-card">
            <span class="lp-step-num">04</span>
            <h3>Konfirmasi &amp; Tim SAR</h3>
            <p>Pada fase Siaga/Awas di zona terdampak (≤10 km), perangkat tanpa respons 3 fase mengunci GPS terakhir di SQL untuk membantu Tim SAR.</p>
          </article>
        </div>

        <div class="lp-apk-strip">
          <div>
            <b>APK Pendukung Pengujian Alarm &amp; Strobo 4 Level</b>
            <p>Digunakan untuk simulasi bunyi alarm per level, senter LED SOS, dan pemicu bencana otomatis dari server Laravel ke perangkat Android.</p>
          </div>
          <a class="lp-btn-primary" href="{{ route('apk.download') }}">⬇ Unduh APK Pendukung Tes</a>
        </div>
      </div>
    </section>

    <section id="uji-sistem" class="lp-section">
      <div class="lp-container">
        <div class="lp-sec-head split">
          <div>
            <span class="lp-sec-badge">PANEL PENGUJI · VERIFIKASI INOVASI</span>
            <h2>Uji Broadcast Otomatis Database Kependudukan SQL</h2>
            <p>Simulasikan kenaikan status gunung api dan uji pengiriman otomatis WhatsApp (Fonnte) &amp; Email ke warga terdaftar di MySQL secara real-time.</p>
          </div>
          <button type="button" class="btn danger small" id="btn-stop-all-sound">Matikan Alarm Aktif</button>
        </div>

        <section class="card test-studio-card">
          <div class="section-title">
            <div>
              <h2>Studio Uji Broadcast 4 Level PVMBG × 4 Zona Jarak</h2>
              <small style="color:var(--muted)">Pesan dan alarm otomatis menyesuaikan jarak penerima: ≤10 km (evakuasi + SAR), 10–50 km (abu &amp; lahar), 50–150 km (regional), &gt;150 km (berita tenang).</small>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <span class="tag green" id="bc-sql-badge">MySQL · 44 Warga</span>
              <button type="button" class="btn light small" id="btn-open-admin-db">👥 Kelola Data SQL (Admin)</button>
            </div>
          </div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:16px">
            <div class="ts-control-bar">
              <div class="ts-input-group">
                <label for="bc-volcano-select">Gunung Api Pemicu Simulasi</label>
                <select id="bc-volcano-select" class="ts-field">
                  <option value="G. Merapi|-7.541|110.446">G. Merapi (DIY / Jawa Tengah)</option>
                  <option value="G. Semeru|-8.108|112.922">G. Semeru (Jawa Timur)</option>
                  <option value="G. Awu|3.689|125.447">G. Awu (Sulawesi Utara)</option>
                  <option value="G. Ibu|1.488|127.630">G. Ibu (Maluku Utara)</option>
                  <option value="G. Anak Krakatau|-6.102|105.423">G. Anak Krakatau (Lampung)</option>
                  <option value="G. Tangkuban Parahu|-6.770|107.600">G. Tangkuban Parahu (Jawa Barat)</option>
                  <option value="G. Gede|-6.780|106.980">G. Gede (Jawa Barat)</option>
                  <option value="G. Lewotobi Laki-laki|-8.542|122.775">G. Lewotobi Laki-laki (NTT)</option>
                </select>
              </div>
              <div class="ts-input-group">
                <label for="bc-extra-wa">No. WA Penguji (Opsional · Terima Live)</label>
                <input id="bc-extra-wa" class="ts-field" placeholder="Contoh: 08159816230">
              </div>
              <div class="ts-input-group">
                <label for="bc-extra-email">Email Penguji (Opsional · Teks Biasa)</label>
                <input id="bc-extra-email" class="ts-field" type="email" placeholder="Contoh: penguji@gmail.com">
              </div>
              <div class="ts-toggle-col">
                <label class="ts-check"><input type="checkbox" id="bc-send-live" checked> <span>Kirim Live Fonnte &amp; SMTP</span></label>
                <label class="ts-check"><input type="checkbox" id="bc-play-alarm" checked> <span>Putar Alarm &amp; Strobo (≥ Waspada)</span></label>
              </div>
            </div>

            <div class="ts-level-grid">
              <article class="ts-lvl-card lv1" id="ts-card-1">
                <div class="ts-lvl-top">
                  <span class="ts-lvl-code">LEVEL I · NORMAL</span>
                  <span class="ts-lvl-chip">SEMUA JARAK · 0 ALARM</span>
                </div>
                <h3>Info Harian Ketenangan</h3>
                <p>Berlaku di semua jarak tanpa alarm. Menampilkan gunung radius 150 km atau gunung terdekat untuk kota jauh.</p>
                <button type="button" class="ts-lvl-btn lv1" data-test-level="1">🟢 Tes Level I (Normal)</button>
              </article>

              <article class="ts-lvl-card lv2" id="ts-card-2">
                <div class="ts-lvl-top">
                  <span class="ts-lvl-code">LEVEL II · WASPADA</span>
                  <span class="ts-lvl-chip">FOKUS ≤10 KM SAJA</span>
                </div>
                <h3>Peringatan Jarak Terdekat</h3>
                <p>Difokuskan khusus bagi warga ≤10 km dari kawah (nada halus, masker &amp; batas kawah). Warga &gt;10 km aman.</p>
                <button type="button" class="ts-lvl-btn lv2" data-test-level="2">🟡 Tes Level II (Waspada)</button>
              </article>

              <article class="ts-lvl-card lv3" id="ts-card-3">
                <div class="ts-lvl-top">
                  <span class="ts-lvl-code">LEVEL III · SIAGA</span>
                  <span class="ts-lvl-chip">≤10 KM &amp; 10–50 KM</span>
                </div>
                <h3>Persiapan Tas Siaga &amp; Penyangga</h3>
                <p>≤10 km: kumpulkan dokumen &amp; barang berharga di satu tas siaga + SAR aktif. 10–50 km: Peringatan Zona.</p>
                <button type="button" class="ts-lvl-btn lv3" data-test-level="3">🟠 Tes Level III (Siaga)</button>
              </article>

              <article class="ts-lvl-card lv4" id="ts-card-4">
                <div class="ts-lvl-top">
                  <span class="ts-lvl-code">LEVEL IV · AWAS</span>
                  <span class="ts-lvl-chip">4 ZONA + SAR ≤10 KM</span>
                </div>
                <h3>Peringatan Darurat Penuh</h3>
                <p>≤10 km: Peringatan Darurat + evakuasi &amp; SAR. 10–50 km: Peringatan Zona. 50–150 km: Regional. &gt;150 km: Kabar.</p>
                <button type="button" class="ts-lvl-btn lv4" data-test-level="4">🔴 Tes Level IV (Awas)</button>
              </article>
            </div>

            <div id="bc-status-msg" class="ts-status-banner">Pilih salah satu kartu Level I–IV di atas untuk melihat isi pesan WhatsApp &amp; Email end-user pada keempat zona jarak.</div>

            <div class="ts-kpi-grid">
              <div class="ts-kpi red"><span>Zona 1 · Terdampak (≤10 km)</span><strong id="bc-kpi-z1">—</strong><small>Evakuasi · SAR aktif (Lv3/4)</small></div>
              <div class="ts-kpi amber"><span>Zona 2 · Penyangga (10–50 km)</span><strong id="bc-kpi-z2">—</strong><small>Abu &amp; Lahar · Tanpa Mengungsi</small></div>
              <div class="ts-kpi blue"><span>Zona 3 · Regional (50–150 km)</span><strong id="bc-kpi-z3">—</strong><small>Info Angin · 0 Alarm</small></div>
              <div class="ts-kpi green"><span>Zona 4 · Jauh (&gt;150 km)</span><strong id="bc-kpi-z4">—</strong><small>Kabar Berita · 0 Alarm</small></div>
            </div>

            <div id="delivery-log-chips" style="display:flex;flex-wrap:wrap;gap:6px"></div>

            <div class="ts-preview-panel">
              <div class="ts-preview-tabs" style="justify-content:space-between;align-items:center">
                <div style="display:flex;flex-wrap:wrap;gap:6px" id="preview-zone-tabs">
                  <button type="button" class="active" data-zone="zona_1_dekat">🔴 Zona 1 (≤10 km)</button>
                  <button type="button" data-zone="zona_2_penyangga">🟡 Zona 2 (10–50 km)</button>
                  <button type="button" data-zone="zona_3_regional">🔵 Zona 3 (50–150 km)</button>
                  <button type="button" data-zone="zona_4_jauh">📰 Zona 4 (&gt;150 km)</button>
                </div>
                <div style="display:flex;gap:6px" id="preview-format-tabs">
                  <button type="button" class="active" data-fmt="wa">💬 WhatsApp</button>
                  <button type="button" data-fmt="email">📧 Email (Teks)</button>
                </div>
              </div>
              <div class="ts-wa-stage" id="wa-stage-wrap">
                <div class="ts-wa-bubble">
                  <pre id="wa-result-box" class="ts-wa-pre">Klik salah satu kartu Level I–IV di atas untuk melihat tampilan pesan WhatsApp murni yang diterima masyarakat pada masing-masing zona jarak.</pre>
                </div>
              </div>
              <div id="email-plain-wrap" class="ts-email-plain-wrap is-hidden">
                <div class="ts-email-subj" id="email-subj-line">Subjek: —</div>
                <pre id="email-plain-box" class="ts-wa-pre">Klik salah satu kartu Level I–IV di atas untuk melihat isi pesan Email teks biasa.</pre>
              </div>
            </div>
          </div>
        </section>
      </div>
    </section>
  </main>

  <footer class="lp-footer">
    <div class="lp-container lp-footer-inner">
      <div>
        <strong>GEO-SIGAP · Tim GEO-SIGAP (Laravel Framework)</strong>
        <small>MAGMA API Hackathon 2026 · Badan Geologi, Kementerian ESDM · {{ $nowLabel }}</small>
      </div>
      <div class="lp-footer-nums">
        Hotline Darurat Nasional: <b>115 SAR</b> · <b>117 BNPB</b> · <b>119 Medis</b>
      </div>
    </div>
  </footer>

  <div id="vault-modal-backdrop" class="vol-modal-backdrop is-hidden" role="dialog" aria-modal="true">
    <div class="vol-modal-card admin-modal-wide">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <div>
          <span class="tag green">Admin Pemerintah · Laravel SQL Kependudukan, Log SAR &amp; AES-256-GCM Vault</span>
          <h2 style="margin:6px 0 0;font-size:18px;color:var(--navy-dark)">Panel Admin — Database Penduduk, Log SAR &amp; Server Vault</h2>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <a href="{{ route('admin.panel') }}" class="btn small" style="text-decoration:none">Portal Admin Penuh →</a>
          <button type="button" class="btn light small" id="btn-close-vault">✕ Tutup</button>
        </div>
      </div>

      <div class="ts-preview-tabs" id="admin-modal-tabs" style="margin-top:2px;flex-shrink:0">
        <button type="button" class="active" data-admtab="db">👥 Database Penduduk SQL</button>
        <button type="button" data-admtab="sar">🚨 Log SAR (≤10 km) &amp; Konfirmasi</button>
        <button type="button" data-admtab="vault">🔐 Keamanan Secret Key &amp; Server Vault</button>
      </div>

      <div class="admin-modal-body">
        <div id="admin-tab-db" style="display:flex;flex-direction:column;gap:12px">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
            <small style="color:var(--muted)">Input data warga desa/kecamatan oleh pemerintah/penguji (minimal No. WA, Email opsional). Warga otomatis masuk target broadcast tanpa instal aplikasi.</small>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <span class="tag blue" id="cit-total-tag">0 warga</span>
              <span class="tag amber" id="cit-waonly-tag">0 hanya WA</span>
              <span class="tag green" id="cit-live-tag">0 aktif live</span>
            </div>
          </div>

          <form id="add-citizen-form" class="admin-add-form">
            <div style="font-size:12px;font-weight:800;color:var(--navy-dark);margin-bottom:8px">+ Tambah Penduduk / Nomor Penguji ke SQL</div>
            <div class="lp-cit-form-grid">
              <div class="ts-input-group">
                <label for="cit-name">Nama Warga *</label>
                <input id="cit-name" class="ts-field" required placeholder="Contoh: Ibu Rina / Penguji">
              </div>
              <div class="ts-input-group">
                <label for="cit-zone">Kecamatan &amp; Desa (Wilayah) *</label>
                <select id="cit-zone" class="ts-field" required></select>
              </div>
              <div class="ts-input-group">
                <label for="cit-wa">No. WhatsApp *</label>
                <input id="cit-wa" class="ts-field" required placeholder="08159816230">
              </div>
              <div class="ts-input-group">
                <label for="cit-email">Email (Opsional)</label>
                <input id="cit-email" class="ts-field" type="email" placeholder="Boleh dikosongkan">
              </div>
              <div class="ts-input-group">
                <label for="cit-rentan">Kategori</label>
                <select id="cit-rentan" class="ts-field">
                  <option value="umum">Umum</option>
                  <option value="lansia">Lansia</option>
                  <option value="balita">Balita</option>
                  <option value="ibu_hamil">Ibu Hamil</option>
                  <option value="disabilitas">Disabilitas</option>
                </select>
              </div>
              <button type="submit" class="btn small" style="height:38px">Simpan ke SQL</button>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;flex-wrap:wrap;gap:8px">
              <label class="ts-check"><input type="checkbox" id="cit-is-live" checked> <span>Tandai sebagai Nomor Uji Live (menerima WA Fonnte / SMTP nyata saat broadcast)</span></label>
              <span id="cit-form-msg" style="font-size:12px;font-weight:700;color:var(--blue)"></span>
            </div>
          </form>

          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
            <div class="ts-preview-tabs" id="cit-filter-tabs" style="margin:0">
              <button type="button" class="active" data-cat="all">Semua Warga</button>
              <button type="button" data-cat="dekat_gunung">Radius ≤150 km</button>
              <button type="button" data-cat="jauh_aman">Wilayah Jauh &gt;150 km</button>
              <button type="button" data-cat="live_only">Khusus Live</button>
            </div>
            <input id="cit-search-input" class="ts-field" placeholder="Cari nama, desa, kecamatan, atau WA..." style="max-width:250px">
          </div>

          <div style="overflow-x:auto;max-height:330px;overflow-y:auto;border:1px solid #e2ecf6;border-radius:12px">
            <table class="sar-table">
              <thead>
                <tr>
                  <th>Kategori</th>
                  <th>Nama Warga</th>
                  <th>Kecamatan &amp; Desa</th>
                  <th>Kontak (WA / Email)</th>
                  <th>Titik Kumpul Resmi</th>
                  <th>Mode Kirim</th>
                </tr>
              </thead>
              <tbody id="citizens-tbody"></tbody>
            </table>
          </div>
        </div>

        <div id="admin-tab-sar" class="is-hidden" style="display:flex;flex-direction:column;gap:12px">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
            <small style="color:var(--muted)">Pencatatan lokasi terakhir Tim SAR hanya aktif pada zona benar-benar dekat &amp; terdampak (≤10 km / KRB) untuk perangkat tanpa respons 3 fase.</small>
            <div style="display:flex;gap:6px">
              <a class="btn light small" href="api/sar-beacon?export=csv" target="_blank">CSV SAR</a>
              <a class="btn light small" href="api/sar-beacon?export=geojson" target="_blank">GeoJSON</a>
              <button type="button" class="btn light small" id="btn-refresh-sar-all">↻ Muat Ulang</button>
            </div>
          </div>
          <div class="ts-kpi-grid">
            <div class="ts-kpi red"><span>Prioritas SAR (≤10 km)</span><strong id="sar-stat-priority">0</strong></div>
            <div class="ts-kpi green"><span>Konfirmasi Selamat</span><strong id="conf-stat-safe">0</strong></div>
            <div class="ts-kpi amber"><span>Butuh Bantuan</span><strong id="conf-stat-help">0</strong></div>
            <div class="ts-kpi blue"><span>Korban Jiwa</span><strong id="conf-stat-casualty">0</strong></div>
          </div>
          <div style="overflow-x:auto;max-height:220px;overflow-y:auto;border:1px solid #e2ecf6;border-radius:12px">
            <table class="sar-table">
              <thead>
                <tr><th>Status</th><th>Warga / Perangkat</th><th>Koordinat GPS</th><th>Kejadian</th><th>Aksi</th></tr>
              </thead>
              <tbody id="sar-beacons-tbody"></tbody>
            </table>
          </div>
          <div id="confirmations-list" class="confirmations-list" style="max-height:150px;overflow:auto"></div>
        </div>

        <div id="admin-tab-vault" class="is-hidden" style="display:flex;flex-direction:column;gap:12px">
          <table class="audit-table">
            <tbody id="security-audit-tbody"></tbody>
          </table>

          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn secondary small" id="btn-test-magma-token">Cek Status Token MAGMA (1x/Jam)</button>
            <button type="button" class="btn danger small" id="btn-nda-purge">NDA Purge (Pasal 7)</button>
            <span id="security-action-msg" style="font-size:12px;color:var(--navy-dark);align-self:center"></span>
          </div>

          <form id="vault-config-form" class="ts-vault-grid" style="border-top:1px solid #e2e8f0;padding-top:12px">
            <div class="ts-input-group">
              <label for="v-magma-app-id">MAGMA App ID (kosongkan jika sudah tersimpan)</label>
              <input id="v-magma-app-id" class="ts-field" placeholder="Masukkan App ID tim MAGMA Hackathon">
            </div>
            <div class="ts-input-group">
              <label for="v-magma-secret-key">MAGMA Secret Key (dienkripsi AES-256-GCM)</label>
              <input id="v-magma-secret-key" class="ts-field" type="password" placeholder="Masukkan Secret Key tim">
            </div>
            <div class="ts-input-group">
              <label for="v-magma-base-url">MAGMA API Base URL</label>
              <input id="v-magma-base-url" class="ts-field" value="https://vsi.esdm.go.id/data">
            </div>
            <div class="ts-input-group">
              <label>SMTP Host &amp; Port</label>
              <div style="display:flex;gap:6px">
                <input id="v-smtp-host" class="ts-field" value="smtp.gmail.com" style="flex:2">
                <input id="v-smtp-port" class="ts-field" value="587" style="flex:1">
              </div>
            </div>
            <div class="ts-input-group">
              <label for="v-smtp-user">Email Pengirim (Gmail / SMTP User)</label>
              <input id="v-smtp-user" class="ts-field" placeholder="contoh@gmail.com">
            </div>
            <div class="ts-input-group">
              <label for="v-smtp-pass">SMTP App Password</label>
              <input id="v-smtp-pass" class="ts-field" type="password" placeholder="•••• •••• •••• ••••">
            </div>
            <div class="ts-input-group">
              <label for="v-fonnte-token">Token Fonnte WA</label>
              <input id="v-fonnte-token" class="ts-field" type="password" placeholder="Token Fonnte WA tim">
            </div>
            <div style="display:flex;align-items:flex-end;gap:8px">
              <button type="submit" class="btn small">Simpan ke Vault Terenkripsi</button>
              <span id="vault-save-msg" style="font-size:11.5px;color:var(--blue);font-weight:600"></span>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div id="notif-confirm-modal" class="vault-modal is-hidden" role="dialog" aria-modal="true" aria-labelledby="notif-modal-title">
    <div class="vault-modal-card" style="max-width:540px">
      <div class="vault-modal-head">
        <div>
          <strong id="notif-modal-title">Pusat Notifikasi GEO-SIGAP</strong>
          <small id="notif-modal-sub">Pilih notifikasi kejadian gunung api terbaru untuk mengisi konfirmasi keselamatan</small>
        </div>
        <button type="button" class="btn light small" id="btn-close-notif-form">Tutup</button>
      </div>

      <!-- STEP 1: DAFTAR NOTIFIKASI -->
      <div id="notif-inbox-view" style="padding:14px 16px;display:flex;flex-direction:column;gap:10px;max-height:70vh;overflow-y:auto">
        <div id="notif-inbox-list" style="display:flex;flex-direction:column;gap:8px"></div>
      </div>

      <!-- STEP 2: FORM KONFIRMASI UNTUK KEJADIAN YANG DIPILIH -->
      <div id="notif-form-view" class="is-hidden" style="padding:14px 18px;display:flex;flex-direction:column;gap:12px;max-height:74vh;overflow-y:auto">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:10px 12px">
          <div>
            <small style="display:block;font-size:10.5px;font-weight:700;color:#1d4ed8;text-transform:uppercase">Konfirmasi untuk Kejadian:</small>
            <strong id="nf-event-banner" style="font-size:13.5px;color:#0f2d5c">—</strong>
          </div>
          <button type="button" class="btn light small" id="btn-notif-back">← Daftar</button>
        </div>

        <div style="display:flex;gap:8px">
          <button type="button" class="btn safe small" id="nf-mode-safe" style="flex:1">✓ Saya Selamat</button>
          <button type="button" class="btn danger small" id="nf-mode-help" style="flex:1;opacity:0.65">⚠ Saya Butuh Bantuan</button>
        </div>
        <form id="notif-confirm-form" style="display:flex;flex-direction:column;gap:10px">
          <input type="hidden" id="nf-status" value="selamat">
          <input type="hidden" id="nf-event-title" value="">
          <input type="hidden" id="nf-event-level" value="3">
          <div class="ts-input-group">
            <label for="nf-name">Nama Lengkap *</label>
            <input id="nf-name" class="ts-field" required placeholder="Contoh: Budi Santoso">
          </div>
          <div class="ts-input-group">
            <label for="nf-phone">Nomor WhatsApp / Telepon</label>
            <input id="nf-phone" class="ts-field" placeholder="0812...">
          </div>
          <div class="ts-input-group">
            <label for="nf-location">Lokasi / Desa / Posko Saat Ini</label>
            <input id="nf-location" class="ts-field" placeholder="Contoh: Desa Rajabasa, Kec. Kalianda">
          </div>
          <div id="nf-help-extra" class="is-hidden" style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div class="ts-input-group">
              <label for="nf-injured">Jumlah Luka / Terjebak</label>
              <input id="nf-injured" type="number" min="0" value="0" class="ts-field">
            </div>
            <div class="ts-input-group">
              <label for="nf-casualty">Jumlah Korban Jiwa</label>
              <input id="nf-casualty" type="number" min="0" value="0" class="ts-field">
            </div>
          </div>
          <div class="ts-input-group">
            <label for="nf-notes">Keterangan Tambahan</label>
            <textarea id="nf-notes" class="ts-field" rows="2" placeholder="Kondisi saat ini atau kebutuhan evakuasi..."></textarea>
          </div>
          <div id="nf-feedback" style="font-size:12px;font-weight:700;min-height:18px"></div>
          <button type="submit" class="btn safe" id="nf-submit-btn" style="width:100%">Kirim Konfirmasi Selamat ke SQL</button>
        </form>
      </div>
    </div>
  </div>

  <div id="strobe-overlay" class="strobe-overlay is-hidden" role="dialog" aria-modal="true">
    <div class="strobe-card">
      <div class="strobe-top">
        <span class="strobe-level-badge" id="strobe-level-badge">LEVEL IV (AWAS)</span>
      </div>
      <h2 id="strobe-headline">Peringatan Status PVMBG</h2>
      <p id="strobe-official-desc"></p>
      <div class="strobe-meta-line" id="strobe-meta-line"></div>
      <ul id="strobe-solutions" class="strobe-solutions"></ul>
      <div class="strobe-actions" id="strobe-actions">
        <button type="button" class="btn safe" id="strobe-safe-btn" style="width:100%">✓ Saya Mengerti, Matikan</button>
      </div>
    </div>
  </div>
@endsection

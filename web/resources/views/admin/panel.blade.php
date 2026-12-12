<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Administrator — GEO-SIGAP AI (Laravel 13)</title>
  <link rel="icon" type="image/png" href="{{ url('assets/logo-geosigap.png') }}">
  <link rel="stylesheet" href="{{ url('assets/admin.css?v=2') }}">
</head>
<body class="adm-body" data-admin-base="{{ url('admin') }}">
  <div class="adm-shell">
    <aside class="adm-sidebar">
      <div class="adm-side-brand">
        <img src="{{ url('assets/logo-geosigap.png') }}" alt="GEO-SIGAP AI">
        <div>
          <strong>GEO-SIGAP AI</strong>
          <small>Admin Control Center</small>
        </div>
      </div>

      <nav class="adm-nav" id="adm-nav">
        <button type="button" class="active" data-tab="overview">Ringkasan &amp; Laporan</button>
        <button type="button" data-tab="api-logs">Log Penggunaan API</button>
        <button type="button" data-tab="victims">CRUD Korban Jiwa</button>
        <button type="button" data-tab="users">CRUD Login Pengguna</button>
        <button type="button" data-tab="broadcasts">Broadcast &amp; SAR</button>
        <button type="button" data-tab="vault">Keamanan Vault</button>
      </nav>

      <div class="adm-side-footer">
        <div class="adm-user-box">
          <strong>{{ $adminUser->name ?? 'Administrator' }}</strong>
          <small>{{ $adminUser->email ?? '' }} · {{ strtoupper((string) ($adminUser->role ?? 'ADMIN')) }}</small>
        </div>
        <div class="adm-side-actions">
          <a href="{{ route('dashboard') }}" class="adm-btn light small">Web Publik</a>
          <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;flex:1">
            @csrf
            <button type="submit" class="adm-btn danger small full">Keluar</button>
          </form>
        </div>
      </div>
    </aside>

    <main class="adm-main">
      <header class="adm-topbar">
        <div>
          <h1 id="adm-page-title">Ringkasan Eksekutif &amp; Laporan</h1>
          <small class="adm-muted">Laravel 13 Administrator · {{ $nowLabel }}</small>
        </div>
        <div class="adm-top-actions">
          <button type="button" class="adm-btn light small" id="btn-adm-refresh">↻ Muat Ulang</button>
          <button type="button" class="adm-btn primary small" onclick="window.print()">Cetak / PDF</button>
        </div>
      </header>

      <div id="adm-toast" class="adm-toast is-hidden"></div>

      <!-- TAB 1: RINGKASAN & LAPORAN -->
      <section id="tab-overview" class="adm-tab">
        <div class="adm-kpi-grid">
          <article class="adm-kpi blue"><span>Total Panggilan API</span><strong id="k-api-calls">0</strong><small id="k-api-ms">Rata-rata 0 ms</small></article>
          <article class="adm-kpi red"><span>Korban Jiwa / Luka</span><strong id="k-casualties">0</strong><small id="k-injured">Luka/terjebak: 0</small></article>
          <article class="adm-kpi green"><span>Konfirmasi Selamat</span><strong id="k-safe">0</strong><small id="k-help">Butuh bantuan: 0</small></article>
          <article class="adm-kpi amber"><span>Beacon SAR (≤10 km)</span><strong id="k-sar">0</strong><small id="k-sar-prio">Prioritas SAR: 0</small></article>
          <article class="adm-kpi navy"><span>Warga SQL Terdaftar</span><strong id="k-citizens">0</strong><small id="k-zones">22 wilayah desa/kecamatan</small></article>
          <article class="adm-kpi purple"><span>Akun Pengguna Admin</span><strong id="k-users">0</strong><small id="k-broadcasts">Broadcast tercatat: 0</small></article>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Pusat Ekspor Laporan (CSV &amp; Cetak PDF)</h2>
              <small class="adm-muted">Unduh rekapitulasi resmi untuk evaluasi BPBD, Tim SAR, dan juri hackathon.</small>
            </div>
          </div>
          <div class="adm-export-grid">
            <a href="{{ url('admin/export/victims') }}" class="adm-btn primary">Unduh Laporan Korban (CSV)</a>
            <a href="{{ url('admin/export/api_logs') }}" class="adm-btn light">Unduh Log Penggunaan API (CSV)</a>
            <a href="{{ url('admin/export/broadcasts') }}" class="adm-btn light">Unduh Laporan Broadcast (CSV)</a>
            <a href="{{ url('admin/export/sar') }}" class="adm-btn light">Unduh Koordinat Tim SAR (CSV)</a>
            <a href="{{ url('admin/export/users') }}" class="adm-btn light">Unduh Daftar Pengguna (CSV)</a>
          </div>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Endpoint API Paling Sering Diakses</h2>
              <small class="adm-muted">Statistik trafik otomatis dari middleware Laravel <code>ApiUsageLoggerMiddleware</code>.</small>
            </div>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead><tr><th>Endpoint</th><th>Total Hit</th><th>Rata-rata Latensi</th></tr></thead>
              <tbody id="top-endpoints-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 2: LOG PENGGUNAAN API -->
      <section id="tab-api-logs" class="adm-tab is-hidden">
        <div class="adm-kpi-grid cols-4">
          <article class="adm-kpi blue"><span>Total Request</span><strong id="al-total">0</strong></article>
          <article class="adm-kpi green"><span>Respons Sukses (2xx)</span><strong id="al-ok">0</strong></article>
          <article class="adm-kpi red"><span>Error (4xx / 5xx)</span><strong id="al-err">0</strong></article>
          <article class="adm-kpi amber"><span>Rata-rata Latensi</span><strong id="al-avg">0 ms</strong></article>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Riwayat Log Penggunaan API</h2>
              <small class="adm-muted">Mencatat seluruh permintaan API dari Web Browser, Android APK, maupun API Client.</small>
            </div>
            <div class="adm-toolbar">
              <input id="al-search" class="adm-input" placeholder="Cari endpoint / IP / method...">
              <select id="al-source" class="adm-input">
                <option value="all">Semua Sumber</option>
                <option value="web_browser">Web Browser</option>
                <option value="android_apk">Android APK</option>
                <option value="api_client">API Client</option>
              </select>
              <select id="al-status" class="adm-input">
                <option value="all">Semua Status</option>
                <option value="ok">Sukses (2xx)</option>
                <option value="error">Error (4xx/5xx)</option>
              </select>
              <a href="{{ url('admin/export/api_logs') }}" class="adm-btn light small">CSV</a>
              <button type="button" class="adm-btn danger small" id="btn-clear-api-logs">Bersihkan Log</button>
            </div>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead>
                <tr><th>Waktu</th><th>Method</th><th>Endpoint</th><th>Status</th><th>Latensi</th><th>Sumber</th><th>IP</th></tr>
              </thead>
              <tbody id="api-logs-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 3: CRUD DATA KORBAN JIWA -->
      <section id="tab-victims" class="adm-tab is-hidden">
        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Manajemen Data Korban Jiwa &amp; Konfirmasi Keselamatan</h2>
              <small class="adm-muted">Tambah, perbarui status penanganan, atau hapus data laporan korban di tabel MySQL <code>victim_confirmations</code>.</small>
            </div>
            <div class="adm-toolbar">
              <input id="vic-search" class="adm-input" placeholder="Cari nama, lokasi, gunung...">
              <select id="vic-status-filter" class="adm-input">
                <option value="all">Semua Status</option>
                <option value="korban_jiwa">Korban Jiwa</option>
                <option value="butuh_bantuan">Butuh Bantuan</option>
                <option value="selamat">Selamat</option>
              </select>
              <a href="{{ url('admin/export/victims') }}" class="adm-btn light small">CSV</a>
              <button type="button" class="adm-btn primary small" id="btn-new-victim">+ Tambah Data Korban</button>
            </div>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead>
                <tr><th>Status</th><th>Nama Pelapor / Korban</th><th>Kejadian &amp; Level</th><th>Luka</th><th>Korban Jiwa</th><th>Lokasi &amp; Catatan</th><th>Aksi</th></tr>
              </thead>
              <tbody id="victims-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 4: CRUD LOGIN PENGGUNA -->
      <section id="tab-users" class="adm-tab is-hidden">
        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Manajemen Akun Login Pengguna &amp; Operator</h2>
              <small class="adm-muted">Kelola akun login portal administrator (Super Admin, Operator BPBD, Tim SAR, Pengamat PVMBG) pada tabel <code>users</code>.</small>
            </div>
            <div class="adm-toolbar">
              <input id="usr-search" class="adm-input" placeholder="Cari nama / email / HP...">
              <select id="usr-role-filter" class="adm-input">
                <option value="all">Semua Role</option>
                <option value="super_admin">Super Admin</option>
                <option value="operator_bpbd">Operator BPBD</option>
                <option value="tim_sar">Tim SAR</option>
                <option value="pengamat_pvmbg">Pengamat PVMBG</option>
              </select>
              <button type="button" class="adm-btn primary small" id="btn-new-user">+ Tambah Pengguna</button>
            </div>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead>
                <tr><th>Nama Lengkap</th><th>Email Login</th><th>Role</th><th>No. HP</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr>
              </thead>
              <tbody id="users-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 5: LOG BROADCAST & BEACON SAR -->
      <section id="tab-broadcasts" class="adm-tab is-hidden">
        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Koordinat Terakhir Tim SAR (≤10 km)</h2>
              <small class="adm-muted">Tandai perangkat telah ditangani atau hapus data uji.</small>
            </div>
            <a href="{{ url('admin/export/sar') }}" class="adm-btn light small">Unduh CSV SAR</a>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead><tr><th>Status</th><th>Perangkat / Warga</th><th>Kejadian</th><th>Koordinat GPS</th><th>Waktu</th><th>Aksi</th></tr></thead>
              <tbody id="adm-sar-tbody"></tbody>
            </table>
          </div>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Riwayat Broadcast WhatsApp &amp; Email SQL</h2>
              <small class="adm-muted">Log pengiriman otomatis ke warga terdaftar di MySQL.</small>
            </div>
            <a href="{{ url('admin/export/broadcasts') }}" class="adm-btn light small">Unduh CSV Broadcast</a>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead><tr><th>Waktu</th><th>Kejadian</th><th>Channel</th><th>Target</th><th>Status</th><th>Ringkasan</th></tr></thead>
              <tbody id="adm-bc-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 6: KEAMANAN VAULT -->
      <section id="tab-vault" class="adm-tab is-hidden">
        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Audit Keamanan Secret Key &amp; Server Vault (AES-256-GCM)</h2>
              <small class="adm-muted">Status enkripsi kredensial MAGMA API v2, Fonnte WA, dan SMTP Gmail.</small>
            </div>
            <button type="button" class="adm-btn safe small" id="btn-test-magma-vault">Aktivasi Token MAGMA (1x/Jam)</button>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <tbody id="adm-vault-tbody"></tbody>
            </table>
          </div>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <div>
              <h2>Konfigurasi Kredensial Server Vault (AES-256-GCM)</h2>
              <small class="adm-muted">Isi kolom yang ingin diperbarui saja. Seluruh kredensial dienkripsi di server dan tidak pernah dikirim ke browser maupun APK.</small>
            </div>
          </div>
          <form id="vault-config-form" class="adm-form-grid">
            <label class="adm-field"><span>MAGMA App ID</span><input id="vc-magma-id" placeholder="65e0d6bd-bcb2-..."></label>
            <label class="adm-field"><span>MAGMA Secret Key</span><input id="vc-magma-secret" type="password" placeholder="eyJhbGciOiJIUzUxMiJ9..."></label>
            <label class="adm-field"><span>Token Fonnte WhatsApp</span><input id="vc-fonnte" type="password" placeholder="Token device Fonnte"></label>
            <label class="adm-field"><span>Email Pengirim (Gmail SMTP)</span><input id="vc-smtp-user" type="email" placeholder="erickyusiandra@gmail.com"></label>
            <label class="adm-field"><span>Gmail App Password (16 karakter)</span><input id="vc-smtp-pass" type="password" placeholder="xxxx xxxx xxxx xxxx"></label>
            <label class="adm-field"><span>SMTP Host &amp; Port</span><input id="vc-smtp-host" value="smtp.gmail.com" placeholder="smtp.gmail.com"></label>
            <div class="adm-modal-actions full">
              <button type="submit" class="adm-btn primary">Simpan ke Vault Terenkripsi (AES-256-GCM)</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>

  <!-- MODAL CRUD KORBAN JIWA -->
  <div id="victim-modal" class="adm-modal-backdrop is-hidden">
    <div class="adm-modal-card">
      <div class="adm-card-head">
        <h2 id="vic-modal-title">Tambah Data Korban / Konfirmasi</h2>
        <button type="button" class="adm-btn light small" data-close-modal="victim-modal">✕</button>
      </div>
      <form id="victim-form" class="adm-form-grid">
        <input type="hidden" id="vf-id">
        <label class="adm-field"><span>Nama Pelapor / Korban *</span><input id="vf-name" required placeholder="Contoh: Bpk. Hadi"></label>
        <label class="adm-field"><span>No. Telepon / WA</span><input id="vf-phone" placeholder="0812..."></label>
        <label class="adm-field">
          <span>Status Kondisi *</span>
          <select id="vf-status">
            <option value="korban_jiwa">Korban Jiwa</option>
            <option value="butuh_bantuan">Butuh Bantuan / Luka</option>
            <option value="selamat">Selamat</option>
          </select>
        </label>
        <label class="adm-field"><span>Kejadian / Gunung Api</span><input id="vf-event" value="G. Merapi"></label>
        <label class="adm-field"><span>Jumlah Luka / Terjebak</span><input id="vf-injured" type="number" min="0" value="0"></label>
        <label class="adm-field"><span>Jumlah Korban Jiwa</span><input id="vf-casualty" type="number" min="0" value="0"></label>
        <label class="adm-field"><span>Level PVMBG (1–4)</span><input id="vf-level" type="number" min="1" max="4" value="4"></label>
        <label class="adm-field"><span>Lokasi / Desa / Posko</span><input id="vf-loc" placeholder="Kec. Cangkringan, Sleman"></label>
        <label class="adm-field full"><span>Catatan Lapangan</span><textarea id="vf-notes" rows="2" placeholder="Keterangan kondisi atau tindakan evakuasi..."></textarea></label>
        <div class="adm-modal-actions full">
          <button type="button" class="adm-btn light" data-close-modal="victim-modal">Batal</button>
          <button type="submit" class="adm-btn primary">Simpan Data Korban</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL CRUD PENGGUNA -->
  <div id="user-modal" class="adm-modal-backdrop is-hidden">
    <div class="adm-modal-card">
      <div class="adm-card-head">
        <h2 id="usr-modal-title">Tambah Akun Pengguna</h2>
        <button type="button" class="adm-btn light small" data-close-modal="user-modal">✕</button>
      </div>
      <form id="user-form" class="adm-form-grid">
        <input type="hidden" id="uf-id">
        <label class="adm-field"><span>Nama Lengkap *</span><input id="uf-name" required placeholder="Nama operator / petugas"></label>
        <label class="adm-field"><span>Email Login *</span><input id="uf-email" type="email" required placeholder="petugas@geosigap.web.id"></label>
        <label class="adm-field">
          <span>Role Akses *</span>
          <select id="uf-role">
            <option value="super_admin">Super Admin</option>
            <option value="operator_bpbd">Operator BPBD</option>
            <option value="tim_sar">Tim SAR</option>
            <option value="pengamat_pvmbg">Pengamat PVMBG</option>
          </select>
        </label>
        <label class="adm-field"><span>No. HP / WhatsApp</span><input id="uf-phone" placeholder="0812..."></label>
        <label class="adm-field"><span>Kata Sandi <small id="uf-pass-hint">(min. 6 karakter)</small></span><input id="uf-password" type="password" placeholder="••••••••"></label>
        <label class="adm-field">
          <span>Status Akun</span>
          <select id="uf-active">
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
        </label>
        <div class="adm-modal-actions full">
          <button type="button" class="adm-btn light" data-close-modal="user-modal">Batal</button>
          <button type="submit" class="adm-btn primary">Simpan Pengguna</button>
        </div>
      </form>
    </div>
  </div>

  <script src="{{ url('assets/admin.js?v=2') }}"></script>
</body>
</html>

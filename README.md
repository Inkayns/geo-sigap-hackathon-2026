<div align="center">

<img src="web/public/assets/logo-geonova.png" alt="GEO-SIGAP AI Logo" width="88" />

# GEO-SIGAP AI — Tim GEONOVA

**Geological Intelligence & Multi-Zone Early Warning Platform**  
*MAGMA API Hackathon 2026 · Pusat Vulkanologi dan Mitigasi Bencana Geologi (PVMBG) · Badan Geologi, Kementerian ESDM RI*

[![Live Demo](https://img.shields.io/badge/Live%20Demo-geosigap.web.id-1d63dc?style=for-the-badge&logo=googlechrome&logoColor=white)](https://geosigap.web.id)
[![Laravel 13](https://img.shields.io/badge/Laravel-13.46-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](web/)
[![Kotlin Android](https://img.shields.io/badge/Android-Kotlin%20%2B%20Compose-3DDC84?style=for-the-badge&logo=android&logoColor=white)](apk/)
[![MAGMA API v2](https://img.shields.io/badge/MAGMA%20API-v2%20Live-ea580c?style=for-the-badge)](web/app/Services/Engine/magma_client.php)
[![Security](https://img.shields.io/badge/Vault-AES--256--GCM-16a34a?style=for-the-badge&logo=letsencrypt&logoColor=white)](SECURITY.md)

<br />

<img src="docs/preview-home.jpg" alt="Tampilan Utama Platform GEO-SIGAP AI" width="100%" style="border-radius:12px;" />

</div>

---

## Ringkasan Eksekutif

**GEO-SIGAP AI** adalah platform peringatan dini kebencanaan geologi berbasis **Laravel 13 (MVC, Eloquent ORM, Blade, REST API)** dan **Android Companion App (Kotlin + Jetpack Compose)** yang terintegrasi langsung dengan **MAGMA Open API v2 (PVMBG — Badan Geologi ESDM)**.

Sistem ini dirancang untuk menjawab dua masalah utama mitigasi bencana di Indonesia:
1. **Hambatan Adopsi Aplikasi (Zero-Install Push)** — Masyarakat di desa/kecamatan lereng gunung tidak perlu menginstal aplikasi atau membuka situs web; pemerintah daerah/BPBD mendaftarkan nomor WhatsApp (dan email opsional) warga ke database SQL kependudukan (`citizens_registry`), lalu sistem otomatis mengirimkan peringatan tepat sasaran berbasis jarak.
2. **Kepanikan Massal & Pencarian Korban** — Informasi dan alarm dibedakan secara presisi menggunakan matriks **4 Level Aktivitas PVMBG × 4 Zona Jarak** (`≤10 km`, `10–50 km`, `50–150 km`, `>150 km`), dilengkapi pencatatan koordinat GPS terakhir **Tim SAR 3-Fase** khusus zona terdampak langsung (`≤10 km`) untuk mengantisipasi ponsel rusak atau tertimbun.

---

## 5 Pilar Inovasi Utama

| # | Pilar Inovasi | Implementasi Teknis |
|---|---|---|
| **1** | **Zero-Install Broadcast (WA & Email)** | Segmentasi otomatis warga terdaftar di MySQL (`citizens_registry` & `population_zones`) menuju **WhatsApp (Fonnte Gateway)** dan **Email Plain-Text (SMTP TLS)** tanpa mengharuskan warga memasang aplikasi. |
| **2** | **Matriks 4 Level PVMBG × 4 Zona Jarak** | Pesan, arahan tindakan, dan alarm beradaptasi otomatis terhadap tingkat aktivitas gunung (Level I–IV) dan jarak Haversine penerima ke pusat kawah. |
| **3** | **Alarm Multi-Sensory & Auto-Trigger APK** | Perbedaan tegas bunyi sirine (*gapless loop* tanpa suara orang), warna kedip layar (*strobe*), dan **senter LED kamera pola SOS Morse (`... --- ...`)** pada Level IV yang dapat terpicu otomatis dari server maupun deteksi MAGMA `≤10 km`. |
| **4** | **Konfirmasi Keselamatan & Beacon SAR 3-Fase** | Tombol **Saya Selamat** tersimpan langsung ke MySQL (`victim_confirmations`); pada zona terdampak `≤10 km`, alarm 3-fase (`Mnt 0–1` → `Mnt 5–6` → `Mnt 10–13`) yang tidak direspons otomatis mengunci koordinat GPS terakhir perangkat di `sar_beacons` (ekspor CSV & GeoJSON). |
| **5** | **Keamanan Zero-Client-Secret & Kepatuhan NDA** | Seluruh kredensial dienkripsi **AES-256-GCM** di Server Vault (`storage/app/geosigap/.vault.enc`) dengan Master Key di luar webroot, `0` kredensial di APK/JS/Git, atomic lock **1x Login / 1 Jam**, serta fitur **NDA Purge (Pasal 7)**. |

---

## Matriks Adaptif 4 Level PVMBG × 4 Zona Jarak

| Level PVMBG | Zona 1 (`≤10 km`) | Zona 2 (`10–50 km`) | Zona 3 (`50–150 km`) | Zona 4 (`>150 km`) |
|---|---|---|---|---|
| **Level I · Normal** | Info Harian Tenang (`0 Alarm`) | Info Harian Tenang (`0 Alarm`) | Info Harian Tenang (`0 Alarm`) | Info Gunung Terdekat (`0 Alarm`) |
| **Level II · Waspada** | **Peringatan Waspada** · Nada halus, belum perlu mengungsi | Aman (`0 Alarm`) | Aman (`0 Alarm`) | Aman (`0 Alarm`) |
| **Level III · Siaga** | **Peringatan Siaga** · Tas siaga dokumen/barang berharga + Rute Posko + **SAR Aktif** | **Peringatan Zona (10–50 km)** · Antisipasi abu & lahar, tanpa mengungsi | Aman (`0 Alarm`) | Aman (`0 Alarm`) |
| **Level IV · Awas** | **PERINGATAN DARURAT** · Evakuasi segera + Sirine Maksimal + LED SOS + **SAR Aktif** | **Peringatan Zona (10–50 km)** · Hujan abu & aliran sungai | **Pembaruan Regional** · Arah angin abu (`0 Alarm`) | **Kabar Geologi** · Info tenang untuk cek kerabat (`0 Alarm`) |

---

## Arsitektur Sistem

```mermaid
flowchart LR
    MAGMA["MAGMA Open API v2\n(PVMBG · Badan Geologi ESDM)"] -->|1x Login / 1 Jam\nBearer Token Reuse| BFF["Laravel 13 Secure BFF\n(AES-256-GCM Server Vault)"]
    BFF <--> DB[("MySQL geo_sigap\n6 Tabel Eloquent")]
    BFF --> WA["WhatsApp Gateway\n(Fonnte Live)"]
    BFF --> MAIL["Email Gateway\n(SMTP Plain-Text TLS)"]
    BFF --> SIG["Auto-Alert Signal\n(/api/alert-signal)"]
    BFF --> WEB["Web Publik & Panel Admin\n(Blade · Responsif Multi-Device)"]
    SIG --> APK["Android Companion APK\n(Sirine + Strobe + LED SOS + SAR)"]
    APK -->|Konfirmasi Selamat\n& Beacon SAR <=10km| BFF
```

---

## Pemanfaatan Resmi MAGMA Open API v2

| Endpoint MAGMA v2 | Pemanfaatan di GEO-SIGAP AI |
|---|---|
| `POST /api/login/stakeholder` | Autentikasi tunggal dengan `flock()` atomic lock & hard cooldown 3.600 detik (1x/jam). |
| `GET /api/v2/volcano/list` | Pemetaan 69 gunung api aktif Indonesia pada peta satelit nasional & filter level. |
| `GET /api/v2/volcano/var` | Laporan visual kawah, kegempaan vulkanik, dan rekomendasi resmi per gunung. |
| `GET /api/v2/volcano/ven` | Feed laporan kejadian letusan (Volcanic Eruption Notice). |
| `GET /api/v2/volcano/vona` | Kode warna penerbangan & arah sebaran abu vulkanik. |
| `GET /api/v2/earthquake-tsunami` | Parameter gempabumi & evaluasi radius terdampak multi-faktor. |
| `GET /api/v2/ground-movement` | Informasi kerentanan gerakan tanah di sekitar koordinat pengguna. |
| `GET /api/public/geohazard/my-location` | Analisis geospasial *point-in-polygon* resmi PVMBG untuk lokasi pengguna. |

---

## Struktur Repositori

```text
geo-sigap-hackathon-2026/
├── web/                            # Aplikasi Web & REST API (Laravel 13 + Eloquent + Blade)
│   ├── app/Http/Controllers/       # DashboardController + 7 API Controllers
│   ├── app/Models/                 # 6 Eloquent Models (PopulationZone, CitizenRegistry, dll.)
│   ├── app/Services/               # GeoSigapService, AlertSignalService & Domain Engine
│   ├── database/migrations/        # Migrasi 6 tabel geo_sigap + Seeder
│   ├── resources/views/            # Blade Templates (responsif HP, tablet, desktop)
│   ├── routes/                     # web.php & api.php (32 rute REST + alias APK)
│   └── public/                     # Aset publik, peta satelit, ikon, & unduhan APK
├── apk/
│   ├── GEO-SIGAP-AI-Mobile.apk     # Installer Android siap pasang (0 secret tertanam)
│   └── source/                     # Source code lengkap Android Studio (Kotlin + Compose)
├── database/schema.sql             # Skema 6 tabel MySQL bersih (geo_sigap)
├── packages/                       # Paket ZIP siap unduh (Web Laravel & Android APK)
├── SECURITY.md                     # Dokumentasi arsitektur AES-256-GCM & kepatuhan NDA
└── README.md
```

---

## Panduan Instalasi Cepat

### 1. Menjalankan Web & Server BFF (Laravel 13)
```bash
cd web
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```
*Atau via XAMPP*: salin isi `web/` ke `C:\xampp\htdocs\geonova`, jalankan `composer install`, impor `database/schema.sql` ke MySQL `geo_sigap`, lalu buka `http://localhost/geonova/`.

### 2. Mengisi Kredensial Aman (Zero-Secret Source)
1. Buka tombol **Admin Vault** di pojok kanan atas → pilih tab **Keamanan Secret Key & Server Vault**.
2. Masukkan `MAGMA App ID`, `MAGMA Secret Key`, `Token Fonnte WA`, dan `SMTP Gmail + App Password` → klik **Simpan ke Vault Terenkripsi**.
3. Seluruh kredensial dienkripsi `AES-256-GCM` di server dan tidak pernah terekspos ke klien maupun Git.

### 3. Menjalankan Aplikasi Android Pendamping
1. Pasang [`apk/GEO-SIGAP-AI-Mobile.apk`](apk/GEO-SIGAP-AI-Mobile.apk) pada perangkat Android (Android 8.0+).
2. Pastikan perangkat dan server Laravel berada pada jaringan yang sama (atau arahkan ke domain live `https://geosigap.web.id`) di menu **Admin Vault → Server & Vault**.

---

## Tim Pengembang — GEONOVA

| Nama | Peran | Fokus Kontribusi |
|---|---|---|
| **Erick Yusiandra** | Ketua Tim · System Architect & Laravel Backend | Arsitektur Laravel 13 BFF, AES-256-GCM Server Vault, Integrasi MAGMA API v2, Broadcast SQL |
| **Indra Prasetyo** | Anggota Tim · Geospatial & Evacuation Engineer | Pemetaan Satelit Nasional, Segmentasi 4 Zona Jarak, Titik Kumpul Kecamatan |
| **Ruki Rizal Nul Fikri** | UI/UX & Mobile Alert Engineer | Antarmuka Responsif Multi-Device, Android Companion App, Alarm 4 Level & Beacon SAR 3-Fase |

---

<div align="center">
  <sub>Dibangun oleh <strong>Tim GEONOVA</strong> untuk <strong>MAGMA API Hackathon 2026</strong> · Kepatuhan penuh terhadap NDA & kebijakan keamanan kredensial PVMBG.</sub>
</div>

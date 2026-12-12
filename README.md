# GEONOVA — GEO-SIGAP AI (Laravel 13 + Android APK)

> **MAGMA API Hackathon 2026** · Badan Geologi / PVMBG, Kementerian ESDM RI

Platform peringatan dini kebencanaan geologi berbasis **Laravel 13** (MVC, Eloquent ORM, Blade, REST API), **MAGMA Open API v2**, dan **Android Companion App** dengan segmentasi 4 Level PVMBG × 4 Zona Jarak, broadcast otomatis WhatsApp (Fonnte) & Email plain-text dari database kependudukan SQL, pemicu alarm + senter LED SOS otomatis, serta pencatatan koordinat Tim SAR khusus zona terdampak (≤10 km).

## Struktur Repositori
```
geonova-hackathon-2026/
├── web/                  # Aplikasi Web & BFF Server (Laravel 13 + Eloquent + Blade)
├── apk/                  # GEO-SIGAP-AI-Mobile.apk + Source Code Android Studio
├── database/schema.sql   # Skema 6 tabel MySQL bersih (geo_sigap)
├── packages/             # Paket ZIP siap jalan (Web Laravel + Android APK)
├── SECURITY.md           # Arsitektur AES-256-GCM Vault & kepatuhan NDA
└── README.md
```

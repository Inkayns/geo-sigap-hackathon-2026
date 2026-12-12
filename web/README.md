# Folder `web/` — Aplikasi Web & BFF Server (Laravel 13 + MySQL)

## Struktur Arsitektur Laravel MVC
- `app/Http/Controllers/` : `DashboardController` + 6 API Controllers (`MagmaController`, `CitizenController`, `BroadcastController`, `AlertSignalController`, `SarBeaconController`, `ConfirmationController`, `SecurityVaultController`).
- `app/Models/` : 6 Eloquent Models (`PopulationZone`, `CitizenRegistry`, `AlertDispatchLog`, `SarBeacon`, `VictimConfirmation`, `ApiCache`).
- `app/Services/` : `GeoSigapService`, `AlertSignalService`, dan modul domain `Engine/` (AES-256-GCM Vault, MAGMA API v2 1x/jam, Formatter 4 Zona Jarak, Fonnte WA, Plain-Text SMTP).
- `routes/web.php` & `routes/api.php` : Rute RESTful Laravel + alias kompatibilitas APK Android.
- `resources/views/` : Blade templates (`layouts/app.blade.php`, `dashboard.blade.php`).
- `database/migrations/` & `database/seeders/` : Migrasi & seeder 6 tabel `geo_sigap`.

## Cara Menjalankan
```bash
cd web
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

# Security Architecture & NDA Compliance — GEO-SIGAP AI (Laravel 13)

- **Zero-Client-Secret BFF**: `0` kredensial di APK Android maupun JS Browser (`GIT_SECRET_LEAKS=0`).
- **AES-256-GCM Server Vault**: Enkripsi kredensial di `web/storage/app/geosigap/.vault.enc` dengan Master Key di luar webroot.
- **Proteksi Apache `.htaccess`**: `.env`, `storage/`, `vendor/`, `app/`, dan `config/` mengembalikan `HTTP 403 Forbidden`.
- **Kebijakan 1x Login / 1 Jam**: Atomic `flock()` lock + cooldown 3.600 detik + reuse Bearer Token.
- **NDA Pasal 7**: Endpoint & tombol **NDA Purge** memusnahkan seluruh Vault & cache pasca lomba.

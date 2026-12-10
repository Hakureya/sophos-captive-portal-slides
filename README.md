# Slide WiFi — Dashboard Slide untuk Halaman Login Sophos (Laravel 11/12/13)

## Fitur
- **Slide:** unggah (dioptimasi otomatis: maks 1920 px, WebP, thumbnail, metadata dihapus), urutan drag-drop, aktif/nonaktif, jadwal **tanggal + jam + hari**, durasi per slide, **arsip** (soft delete, statistik aman).
- **Statistik:** tayangan, **perangkat unik**, jam tersibuk, ekspor **CSV**.
- **Akun:** peran **Admin / Editor / Viewer**, ganti password wajib saat login pertama, reset password oleh admin, **2FA (TOTP)** + kode pemulihan, batas login per email+IP, **riwayat aktivitas**.
- **Portal:** halaman **Pratinjau & Kode** (HP/desktop, langkah 1/2) dengan Custom HTML yang alamat servernya terisi otomatis.
- **Performa:** respons API di-cache + ETag (304), batas permintaan longgar untuk klien di balik NAT, aset admin lokal (tanpa CDN).
- **Ketahanan portal:** gambar yang gagal dimuat dilewati (tanpa ikon rusak atau teks pengganti); bila server dashboard mati atau tidak ada slide yang bisa dimuat, portal langsung ke form login; slide terakhir disimpan di browser sebagai cadangan.

## Instalasi baru
```bash
composer create-project laravel/laravel wifi-slides && cd wifi-slides
cp -r /path/ke/paket/{app,database,resources,routes,public,tests,deploy,tailwind.config.js} .
# isi .env (lihat deploy/.env.production.example): APP_URL, APP_TIMEZONE, DB_*, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan migrate --seed
php artisan storage:link
php artisan optimize
```
Login: `/login` → Anda diminta mengganti password saat pertama masuk. Seeder **menolak jalan** bila `ADMIN_EMAIL`/`ADMIN_PASSWORD` kosong (tidak ada password bawaan).

## Memperbarui dari versi sebelumnya
```bash
# timpa file dari paket ini, lalu:
php artisan migrate          # tambah kolom/tabel baru; data lama aman, akun lama menjadi Admin
php artisan optimize:clear
```
Tekan **Ctrl+F5** di browser. Ganti juga Custom HTML Sophos dengan kode dari menu **Pratinjau & Kode** (versi lama tetap berfungsi, tetapi versi baru punya cadangan offline).

## Memasang di Sophos
Menu **Pratinjau & Kode** → salin kode ke Custom HTML. Alamat server diambil dari `APP_URL`.
Syarat: HTTPS bila halaman login Sophos HTTPS, dan domain/IP server diizinkan untuk klien belum login (walled garden / firewall rule hotspot).

## Di balik proxy / load balancer
Agar IP klien dan skema HTTPS terbaca benar, di `bootstrap/app.php`:
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*'); // atau daftar IP proxy Anda
})
```

## Produksi (lihat folder `deploy/`)
| Berkas | Isi |
|---|---|
| `nginx.conf` | Nginx + PHP-FPM + HTTPS; cache gambar 30 hari; `slider.js` selalu divalidasi (ETag) |
| `php-opcache.ini` | OPcache + batas unggah/memori |
| `.env.production.example` | MariaDB, cache/sesi, APP_URL, zona waktu |
| `backup.sh` | Backup harian database + gambar (cron), simpan 14 hari |
| `uptime-check.sh` | Cek API tiap menit, kirim peringatan webhook saat mati/pulih |

Saran: gunakan MariaDB/MySQL (bukan SQLite) dan Redis untuk cache bila trafik besar. Jalankan `php artisan optimize` setiap deploy.

## Bila terkunci
```bash
php artisan admin:reset email@anda.com        # password sementara acak + matikan 2FA
```

## Mengubah tampilan dashboard
CSS sudah dikompilasi di `public/vendor/admin.css`. Hanya bila Anda menambah kelas Tailwind baru di views:
`npm i -D tailwindcss@3 && npx tailwindcss -c tailwind.config.js -i resources/css/admin.css -o public/vendor/admin.css --minify`

## Tes
`php artisan test` (butuh `phpunit` bawaan Laravel). Tes: API (filter, jadwal, ETag/cache, tayangan, arsip), akses peran, batas login, 2FA, admin terakhir.

## Batasan yang perlu diketahui
- Statistik "unik" memakai ID acak di browser pengunjung (anonim); pengunjung yang menghapus data browser dihitung sebagai perangkat baru.
- 2FA tanpa kode QR (memakai kunci manual / tautan otpauth) agar tidak butuh pustaka tambahan.
- Reset password lewat email tidak ada; gunakan tombol Reset oleh admin atau `php artisan admin:reset`.

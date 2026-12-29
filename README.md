# agusp.id CMS

CMS blog + toko produk digital berbasis **Laravel 13** dan **Tailwind CSS 4**.

## Fitur

- **Blog**: artikel, kategori, tag, halaman statis, komentar dengan moderasi, pencarian, sitemap, SEO per artikel, riwayat revisi
- **Toko produk digital**: katalog, halaman produk, checkout, pembayaran transfer manual + unggah bukti, unduhan pribadi (file disimpan privat), produk gratis
- **Manajemen tema**: 11 tema bawaan, kustomisasi warna/font/sudut/tata letak/susunan beranda, CSS kustom, upload & ekspor paket tema (ZIP)
- **Google AdSense**: isi ID penerbit di Admin → Pengaturan; kode iklan, `ads.txt`, dan bagian iklan di Kebijakan Privasi terpasang otomatis
- **Panel admin** di `/admin`: dashboard, editor artikel (Quill), produk, pesanan, komentar, menu, pengaturan, log aktivitas

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
# atur DB_* di .env, lalu:
php artisan migrate
php artisan storage:link
npm install && npm run build
```

Ganti kata sandi admin lewat terminal:

```bash
php artisan admin:password email@contoh.com KataSandiBaru123
```

## Paket tema

ZIP berisi `theme.json` (wajib) dan opsional `style.css`, `preview.png`, `assets/`.
Contoh paket bisa diunduh dari **Admin → Tema → Unggah tema → Unduh contoh paket**.
Paket tidak boleh berisi file PHP, Blade, atau JavaScript.

## Tes

Tes memakai database MySQL dan otomatis di-rollback:

```bash
APP_URL=http://localhost DB_CONNECTION=mysql DB_DATABASE=agusp_db php artisan test
```

## Keamanan saat online (produksi)

- Arahkan document root web server ke folder `public/`. File `.htaccess` di root proyek hanyalah pengaman cadangan yang mengalihkan semua permintaan ke `public/`, agar `.env`, `.git`, backup database, dan log tidak bisa diunduh.
- Di `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true` (wajib HTTPS), dan kata sandi database yang kuat (bukan `root`).
- Simpan backup database (`storage/backups`) di luar server web, dan jangan pernah commit file `.sql` atau `.env`.
- Isi artikel, halaman, dan deskripsi produk dibersihkan otomatis saat ditampilkan (`App\Support\Html`): skrip, event handler, dan embed selain YouTube/Vimeo dibuang. Kode iklan sengaja tidak difilter, jadi hanya tempel kode dari jaringan iklan tepercaya.
- Jalankan `composer audit` dan `npm audit` secara berkala.

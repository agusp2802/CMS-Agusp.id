# agusp.id CMS

CMS blog + toko produk digital berbasis **Laravel 12** dan **Tailwind CSS 4**.

## Fitur

- **Blog**: artikel, kategori, tag, halaman statis, komentar dengan moderasi, pencarian, sitemap, SEO per artikel, riwayat revisi
- **Toko produk digital**: katalog, halaman produk, checkout, pembayaran transfer manual + unggah bukti, unduhan pribadi (file disimpan privat), produk gratis
- **Manajemen tema**: 11 tema bawaan, kustomisasi warna/font/sudut/tata letak/susunan beranda, CSS kustom, upload & ekspor paket tema (ZIP)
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

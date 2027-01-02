# Gamehub (https://game.agusp.id)

Situs statis di VPS agusp.id, terpisah dari aplikasi Laravel.

| Bagian | Isi |
|---|---|
| `situs/` | Halaman depan, klip gameplay, font, gambar. `pindah.js` menerima simpanan Gerobak Simulator dari alamat lama |
| `susun.sh` | Menggabungkan `situs/` dengan kedua game ke `dist/` (tidak masuk git) |
| `vps/pasang.sh` | Mengirim `dist/situs` ke VPS |
| `lama/`, `vps/alihkan-gerobak.sh` | Pengalihan gerobak.rumahtes.com |

Isi kedua game diambil dari folder "Game Gerobak Simulator" (`balap-becak/becak-barbar.html` dan `web/`).

Memperbarui: `bash gamehub/susun.sh && bash gamehub/vps/pasang.sh`

Menambah game: salin satu `<section class="game">` di `situs/index.html`, taruh klip 4:5 (576x720, sekitar 8 detik, tanpa suara) dan posternya di `situs/klip/`, lalu tambahkan penyalinan gamenya di `susun.sh`.

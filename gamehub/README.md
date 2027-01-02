# Gamehub (https://game.agusp.id)

Halaman depan, statistik, dan unggahan game diatur dari **Admin → Gamehub** di agusp.id (`app/Support/Gamehub.php`, `resources/views/gamehub/home.blade.php`). Folder ini berisi berkas statisnya: kedua game bawaan, klip, font, dan gaya. `situs/index.html` hanya cadangan saat aplikasi mati.

Unggahan dari admin ada di `storage/app/gamehub` pada VPS dan didahulukan nginx atas berkas dari folder ini.

| Bagian | Isi |
|---|---|
| `situs/` | Halaman depan, klip gameplay, font, gambar. `pindah.js` menerima simpanan Gerobak Simulator dari alamat lama |
| `susun.sh` | Menggabungkan `situs/` dengan kedua game ke `dist/` (tidak masuk git) |
| `vps/pasang.sh` | Mengirim `dist/situs` ke VPS |
| `lama/`, `vps/alihkan-gerobak.sh` | Pengalihan gerobak.rumahtes.com |

Isi kedua game diambil dari folder "Game Gerobak Simulator" (`balap-becak/becak-barbar.html` dan `web/`).

Memperbarui: `bash gamehub/susun.sh && bash gamehub/vps/pasang.sh`

Menambah game atau video: lewat Admin → Gamehub.

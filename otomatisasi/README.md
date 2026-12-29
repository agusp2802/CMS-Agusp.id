# Otomatisasi konten

Alur: n8n mencari topik dan fakta → Claude menulis artikel → CMS menyimpannya sebagai draf → draf dikirim ke Telegram → artikel terbit hanya setelah pemilik memberi perintah.

Ada dua versi alur. Pakai salah satu saja:

| Berkas | Claude dijalankan lewat | Biaya |
|---|---|---|
| `n8n-konten-langganan.json` (dipakai) | Claude Code di VPS dengan langganan Claude pemilik | Memakai jatah langganan |
| `n8n-konten-otomatis.json` | Claude API | Bayar per pemakaian, perlu API key |

## Memasang versi langganan

1. Deploy kode, lalu `php artisan migrate --force`.
2. Salin folder `penghubung/` ke VPS dan jalankan `sudo bash pasang.sh`. Ini memasang Claude Code untuk pengguna khusus `aguspai` dan layanan `agusp-ai`.
3. Pemilik menghubungkan langganannya: `sudo agusp-ai-masuk`. Token berlaku satu tahun, lalu ulangi langkah ini.
4. Admin → Pengaturan → Otomatisasi konten → **Buat token**. Token hanya tampil sekali.
5. Di n8n, impor `n8n-konten-langganan.json`, lalu pasang kredensial:
   - **Telegram API** (bot khusus dari @BotFather) di semua node Telegram. Satu bot hanya bisa dipakai satu alur ber-trigger.
   - **Bearer Auth** (token dari langkah 4) di semua node CMS.
6. Isi `ADMIN_ID` di node *Pengaturan* dengan ID Telegram pemilik. Kalau belum tahu, aktifkan alur lalu kirim `/start` ke bot.
7. Aktifkan alur.

Untuk versi API: lewati langkah 2 dan 3, impor `n8n-konten-otomatis.json`, dan pasang kredensial **Anthropic** di node *Riset dan tulis (Claude)*.

## Penghubung

`penghubung/server.mjs` mendengarkan di `172.18.0.1:8765` (jaringan Docker `n8n_default`) dan hanya melayani wadah di jaringan itu. Claude hanya diberi WebSearch dan WebFetch, tanpa shell dan tanpa akses berkas. Hanya satu draf ditulis dalam satu waktu, paling lama 15 menit. Kalau subnet Docker n8n berubah, sesuaikan alamat di `agusp-ai.service` dan `PENGHUBUNG` di node *Pengaturan*.

Log: `sudo journalctl -u agusp-ai`. Model diatur lewat `MODEL` di node *Pengaturan* (`sonnet` atau `opus`).

## Perintah Telegram

`/buat`, `/buat topik`, `/draf`, `terbitkan 40`, `tolak 40`, tombol di bawah draf, atau balas pesan draf dengan "terbitkan".

## Gambar artikel

1. Penghubung (`penghubung/foto.mjs`) mencari foto di Wikimedia Commons dengan kata kunci dari Claude. Hanya lisensi yang boleh dipakai di situs beriklan: public domain, CC0, CC BY, dan CC BY-SA.
2. Claude melihat fotonya dan memilih yang cocok, atau menolak semuanya.
3. CMS mengunduh foto itu (`app/Support/Photo.php`) dan menampilkan nama pembuat serta lisensinya di bawah foto.
4. Kalau tidak ada yang cocok, CMS membuat sampul dari teks (`app/Support/Cover.php`).

Untuk memakai foto sendiri, tekan **Sunting** dan unggah gambar unggulan.

## API CMS

Semua di bawah `/api/otomasi` dengan header `Authorization: Bearer <token>`: `GET konteks`, `GET draf`, `POST draf`, `POST draf/{id}/terbit`, `POST draf/{id}/tolak`. Token hanya bisa menyentuh artikel dengan `source = otomatis`.

# Otomatisasi konten

Alur: n8n mencari topik dan fakta → Claude menulis artikel → CMS menyimpannya sebagai draf → draf dikirim ke Telegram → artikel terbit hanya setelah pemilik memberi perintah.

## Memasang

1. Deploy kode, lalu `php artisan migrate --force`.
2. Admin → Pengaturan → Otomatisasi konten → **Buat token**. Token hanya tampil sekali.
3. Di n8n, impor `n8n-konten-otomatis.json`, lalu pasang kredensial:
   - **Telegram API** (bot khusus dari @BotFather) di semua node Telegram. Satu bot hanya bisa dipakai satu alur ber-trigger.
   - **Anthropic** di node *Riset dan tulis (Claude)*.
   - **Bearer Auth** (token dari langkah 2) di semua node CMS.
4. Isi `ADMIN_ID` di node *Pengaturan* dengan ID Telegram pemilik. Kalau belum tahu, aktifkan alur lalu kirim `/start` ke bot.
5. Aktifkan alur.

## Perintah Telegram

`/buat`, `/buat topik`, `/draf`, `terbitkan 40`, `tolak 40`, tombol di bawah draf, atau balas pesan draf dengan "terbitkan".

## API CMS

Semua di bawah `/api/otomasi` dengan header `Authorization: Bearer <token>`: `GET konteks`, `GET draf`, `POST draf`, `POST draf/{id}/terbit`, `POST draf/{id}/tolak`. Token hanya bisa menyentuh artikel dengan `source = otomatis`.

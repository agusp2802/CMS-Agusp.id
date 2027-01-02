/* Penghitung kunjungan: hanya mengirim nama halaman dan apakah ini kunjungan pertama hari ini (WIB). Tanpa cookie. */
{
  const bagian = location.pathname.split('/')[1] || 'depan', kunci = 'kunjungan-' + bagian;
  const hari = new Date(Date.now() + 252e5).toISOString().slice(0, 10); let baru = 0;
  try { if (localStorage.getItem(kunci) !== hari) { localStorage.setItem(kunci, hari); baru = 1; } } catch { /* penyimpanan dimatikan */ }
  navigator.sendBeacon?.('/hitung', new URLSearchParams({ bagian, baru }));
}

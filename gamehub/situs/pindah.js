/* Menerima simpanan Gerobak Simulator dari alamat lama (gerobak.rumahtes.com), lalu menjalankan permainannya.
   Simpanan dikirim sebagai kode cadangan di belakang tanda #, jadi tidak pernah sampai ke server.
   Isinya diperiksa bacaKode(), dan simpanan yang sudah ada di sini tidak pernah ditimpa. */
const KUNCI = 'gerobak-simulator', m = location.hash.match(/^#pindah=(.+)/);
if (m) {
  history.replaceState(null, '', location.pathname);
  try {
    const { bacaKode } = await import('./js/capaian.js'), { g, capaian } = bacaKode(decodeURIComponent(m[1]));
    if (g && !localStorage.getItem(KUNCI)) {
      localStorage.setItem(KUNCI, JSON.stringify(g));
      if (!localStorage.getItem(KUNCI + '-capaian')) localStorage.setItem(KUNCI + '-capaian', JSON.stringify(capaian));
    }
  } catch { /* tanpa simpanan pun permainan tetap jalan */ }
}
await import('./js/main.js');

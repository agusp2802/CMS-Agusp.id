// Penghubung n8n → Claude Code. Menerima tugas menulis dari n8n, menjalankan `claude -p`
// dengan langganan Claude pemilik, lalu mengembalikan artikel dan daftar halaman yang benar-benar ditemukan.
// Claude di sini hanya punya WebSearch dan WebFetch: tanpa shell, tanpa akses berkas.
import http from 'node:http';
import { spawn } from 'node:child_process';
import { tmpdir } from 'node:os';
import { pilihFoto } from './foto.mjs';

const env = process.env;
const ALAMAT = env.ALAMAT || '127.0.0.1';
const PORT = Number(env.PORT || 8765);
const CLAUDE = env.CLAUDE_BIN || 'claude';
const BATAS_MENIT = Number(env.BATAS_MENIT || 15);
// Hanya wadah n8n yang boleh memanggil: awalan alamat pemanggil, selain alamat server ini sendiri.
const PEMANGGIL = env.PEMANGGIL || '127.0.0.1';
let sibuk = false;

const kirim = (res, kode, isi) => { res.writeHead(kode, { 'content-type': 'application/json' }); res.end(JSON.stringify(isi)); };
const boleh = req => {
  const ip = String(req.socket.remoteAddress || '').replace(/^::ffff:/, '');
  return PEMANGGIL === ALAMAT ? ip === PEMANGGIL : ip.startsWith(PEMANGGIL) && ip !== ALAMAT;
};

// tugas berupa teks, atau daftar blok (teks dan gambar) yang dikirim tanpa alat web.
function jalankan({ system, tugas, skema, model }, menit = BATAS_MENIT) {
  return new Promise(selesai => {
    const blok = Array.isArray(tugas), alat = blok ? '' : 'WebSearch,WebFetch';
    const arg = ['-p', '--output-format', 'stream-json', '--verbose', '--model', model, '--effort', blok ? 'medium' : 'high',
      '--tools', alat, ...(blok ? ['--input-format', 'stream-json'] : ['--allowedTools', alat]), '--permission-mode', 'dontAsk', '--max-turns', '50',
      '--strict-mcp-config', '--setting-sources', '', '--disable-slash-commands', '--no-session-persistence',
      '--system-prompt', system, '--json-schema', JSON.stringify(skema)];
    const anak = spawn(CLAUDE, arg, { cwd: env.RUANG_KERJA || tmpdir(), stdio: ['pipe', 'pipe', 'pipe'] });
    const panggilan = new Map(), ditemukan = new Set();
    let sisa = '', galat = '', akhir = null, habis = false;
    const batas = setTimeout(() => { habis = true; anak.kill('SIGTERM'); setTimeout(() => anak.kill('SIGKILL'), 5000).unref(); }, menit * 60000);

    const baca = baris => {
      let e; try { e = JSON.parse(baris); } catch { return; }
      if (e.type === 'result') akhir = e;
      const isi = Array.isArray(e.message?.content) ? e.message.content : [];
      if (e.type === 'assistant') for (const b of isi) if (b.type === 'tool_use') panggilan.set(b.id, b);
      if (e.type === 'user') for (const b of isi) {
        if (b.type !== 'tool_result' || b.is_error) continue;
        const p = panggilan.get(b.tool_use_id);
        if (p?.name === 'WebSearch') {
          // Hanya daftar tautan hasil pencarian yang dihitung, bukan teks ringkasannya.
          for (const h of e.tool_use_result?.results || []) for (const s of h?.content || []) if (s?.url) ditemukan.add(s.url);
        }
        const kode = e.tool_use_result?.code;
        if (p?.name === 'WebFetch' && kode >= 200 && kode < 300) ditemukan.add(p.input.url);
      }
    };
    anak.stdout.setEncoding('utf8').on('data', d => { const b = (sisa + d).split('\n'); sisa = b.pop(); b.forEach(baca); });
    anak.stderr.setEncoding('utf8').on('data', d => { galat = (galat + d).slice(-2000); });
    anak.on('error', e => { clearTimeout(batas); selesai({ ok: false, alasan: 'Claude Code tidak bisa dijalankan: ' + e.message }); });
    anak.on('close', () => {
      clearTimeout(batas); if (sisa) baca(sisa);
      const pakai = { biaya_setara_usd: akhir?.total_cost_usd, putaran: akhir?.num_turns, detik: Math.round((akhir?.duration_ms || 0) / 1000) };
      if (habis) return selesai({ ok: false, alasan: `Claude belum selesai setelah ${menit} menit dan dihentikan.` });
      if (!akhir) return selesai({ ok: false, alasan: 'Claude berhenti tanpa hasil. ' + galat.trim().slice(0, 400) });
      if (akhir.is_error || !akhir.structured_output) {
        const t = String(akhir.result || akhir.errors?.join(' ') || akhir.subtype || '').slice(0, 400);
        return selesai({ ok: false, alasan: /log ?in|authenticat|oauth|401/i.test(t) ? 'Claude di server belum masuk atau masanya habis. Jalankan agusp-ai-masuk di VPS. (' + t + ')' : 'Claude tidak menghasilkan draf: ' + t, pakai });
      }
      selesai({ ok: true, artikel: akhir.structured_output, ditemukan: [...ditemukan], pakai });
    });
    anak.stdin.on('error', () => {}); anak.stdin.end(blok ? JSON.stringify({ type: 'user', message: { role: 'user', content: tugas } }) + '\n' : tugas);
  });
}

const server = http.createServer((req, res) => {
  if (!boleh(req)) return req.socket.destroy();
  if (req.method === 'GET' && req.url === '/sehat') return kirim(res, 200, { ok: true, sibuk });
  if (req.method !== 'POST' || req.url !== '/tulis') return kirim(res, 404, { ok: false, alasan: 'Alamat tidak dikenal.' });
  let isi = '';
  req.setEncoding('utf8').on('data', d => { isi += d; if (isi.length > 200000) req.destroy(); });
  req.on('end', async () => {
    let d; try { d = JSON.parse(isi); } catch { return kirim(res, 400, { ok: false, alasan: 'JSON tidak sah.' }); }
    if (![d.system, d.tugas].every(x => typeof x === 'string' && x) || typeof d.skema !== 'object' || !/^[a-z][a-z0-9.-]{1,60}$/.test(d.model || '')) return kirim(res, 400, { ok: false, alasan: 'Permintaan tidak lengkap.' });
    if (sibuk) return kirim(res, 200, { ok: false, alasan: 'Claude masih menulis draf lain. Tunggu sampai selesai.' });
    sibuk = true;
    const mulai = Date.now();
    try {
      const h = await jalankan(d);
      if (h.ok && Array.isArray(h.artikel.foto_cari)) {
        // Foto hanya pelengkap: kalau gagal, artikel tetap dikirim.
        const f = await pilihFoto(h.artikel, (system, tugas, skema) => jalankan({ system, tugas, skema, model: d.model }, 4)).catch(e => ({ foto: null, alasan: 'pencarian foto gagal: ' + e.message }));
        Object.assign(h, { foto: f.foto, foto_alasan: f.alasan });
        console.log(JSON.stringify({ foto: f.foto?.halaman || null, alasan: f.alasan, dilihat: f.jumlah }));
      }
      console.log(JSON.stringify({ ok: h.ok, alasan: h.alasan, halaman: h.ditemukan?.length, ...h.pakai, total_detik: Math.round((Date.now() - mulai) / 1000) }));
      kirim(res, 200, h);
    } finally { sibuk = false; }
  });
});
server.requestTimeout = 60000;
server.listen(PORT, ALAMAT, () => console.log(`Siap di ${ALAMAT}:${PORT}`));

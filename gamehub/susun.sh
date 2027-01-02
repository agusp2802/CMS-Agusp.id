#!/bin/bash
# Menyusun isi https://game.agusp.id ke folder dist/ dari situs/ dan folder kedua game.
# Pakai: bash gamehub/susun.sh [folder "Game Gerobak Simulator"]
set -euo pipefail
cd "$(dirname "$0")"
GAME="${1:-/Volumes/Data/project/Game Gerobak Simulator}"
rm -rf dist; mkdir -p dist/situs/becak-barbar dist/lama/js
cp -R situs/. dist/situs/; rm dist/situs/pindah.js
python3 - "$GAME" <<'PY'
import sys
g=sys.argv[1]
def meta(judul,ket,url,gambar,ikon):
    return f'''<script src="/hitung.js" defer></script><meta name="description" content="{ket}"><link rel="canonical" href="https://game.agusp.id/{url}/"><link rel="icon" type="image/png" href="../gambar/{ikon}"><link rel="apple-touch-icon" href="../gambar/{ikon}"><meta property="og:type" content="website"><meta property="og:url" content="https://game.agusp.id/{url}/"><meta property="og:title" content="{judul}"><meta property="og:description" content="{ket}"><meta property="og:image" content="https://game.agusp.id/gambar/{gambar}"><meta name="twitter:card" content="summary_large_image">'''
def ganti(t,a,b):
    assert t.count(a)==1,(a,t.count(a)); return t.replace(a,b)
b=open(g+'/balap-becak/becak-barbar.html').read()
b=ganti(b,'<title>Becak Barbar</title>','<title>Becak Barbar: balap becak 3D di browser</title>'+meta('Becak Barbar','Balap becak 3D dari Makassar sampai Jakarta. Main gratis di browser, tanpa install.','becak-barbar','og.jpg','ikon.png'))
open('dist/situs/becak-barbar/index.html','w').write(b)
PY
cp -R "$GAME/web" dist/situs/gerobak-simulator
cp situs/pindah.js dist/situs/gerobak-simulator/
python3 - <<'PY'
import re
p='dist/situs/gerobak-simulator/index.html'; t=open(p).read()
t=re.sub(r'<meta name="claude:search"[^>]*>','',t)
for a,b in [('<title>Gerobak Simulator</title>','<title>Gerobak Simulator: Warisan Kakek</title><script src="/hitung.js" defer></script><meta name="description" content="Bertani, beternak, dan bangun desa dengan gerobak tarik. Main gratis di browser, tanpa install."><link rel="canonical" href="https://game.agusp.id/gerobak-simulator/"><link rel="icon" type="image/png" href="../gambar/ikon-gerobak.png"><link rel="apple-touch-icon" href="../gambar/ikon-gerobak.png"><meta property="og:type" content="website"><meta property="og:url" content="https://game.agusp.id/gerobak-simulator/"><meta property="og:title" content="Gerobak Simulator"><meta property="og:description" content="Bertani, beternak, dan bangun desa dengan gerobak tarik."><meta property="og:image" content="https://game.agusp.id/gambar/og-gerobak.jpg"><meta name="twitter:card" content="summary_large_image">'),('src="js/main.js"','src="pindah.js"')]:
    assert t.count(a)==1,a; t=t.replace(a,b)
open(p,'w').write(t)
PY
cp lama/index.html dist/lama/
cp "$GAME/web/js/capaian.js" "$GAME/web/js/logika.js" "$GAME/web/js/cerita.js" dist/lama/js/
find dist -name .DS_Store -delete
du -sh dist/situs dist/lama

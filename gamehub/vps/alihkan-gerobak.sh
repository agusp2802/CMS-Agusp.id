#!/bin/bash
# Mengalihkan gerobak.rumahtes.com ke game.agusp.id/gerobak-simulator, lengkap dengan simpanan pemain.
# Berkas lama di /var/www/gerobak.rumahtes.com tidak dihapus; konfigurasi lama disimpan di ~/backups.
set -euo pipefail
cd "$(dirname "$0")/.."
TUJUAN=ubuntu@149.41.198.113; S=(ssh -i "$HOME/.ssh/agusp_id_vps" -o IdentitiesOnly=yes)
COPYFILE_DISABLE=1 tar --no-xattrs -czf - -C dist lama -C ../vps gerobak.rumahtes.com.conf |
  "${S[@]}" "$TUJUAN" 'rm -rf ~/gerobak-alih && mkdir ~/gerobak-alih && tar -xzf - -C ~/gerobak-alih'
"${S[@]}" "$TUJUAN" bash -s <<'JAUH'
set -euo pipefail
N=gerobak.rumahtes.com; A=/etc/nginx/sites-available/$N; C=~/backups/nginx-$N-$(date +%Y%m%d-%H%M%S).conf
sudo nginx -t 2>/dev/null
sudo cp -L /etc/nginx/sites-enabled/$N $C; echo "Cadangan: $C"
sudo mkdir -p /var/www/gerobak-pindah
sudo rsync -rt --delete --chown=root:root --chmod=Du=rwx,Dgo=rx,Fu=rw,Fgo=r ~/gerobak-alih/lama/ /var/www/gerobak-pindah/
sudo cp ~/gerobak-alih/$N.conf $A
if ! sudo nginx -t; then sudo cp $C $A; echo "Konfigurasi ditolak, dikembalikan"; exit 1; fi
sudo systemctl reload nginx; rm -rf ~/gerobak-alih
JAUH

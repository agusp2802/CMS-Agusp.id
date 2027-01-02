#!/bin/bash
# Memasang atau memperbarui https://game.agusp.id. Situs lain di VPS tidak diubah.
# Jalankan gamehub/susun.sh dulu, lalu: bash gamehub/vps/pasang.sh
set -euo pipefail
cd "$(dirname "$0")/.."
TUJUAN=ubuntu@149.41.198.113; S=(ssh -i "$HOME/.ssh/agusp_id_vps" -o IdentitiesOnly=yes)
COPYFILE_DISABLE=1 tar --no-xattrs -czf - -C dist situs -C ../vps game.agusp.id.conf |
  "${S[@]}" "$TUJUAN" 'rm -rf ~/game-kirim && mkdir ~/game-kirim && tar -xzf - -C ~/game-kirim'
"${S[@]}" "$TUJUAN" bash -s <<'JAUH'
set -euo pipefail
N=game.agusp.id; A=/etc/nginx/sites-available/$N; L=/etc/nginx/sites-enabled/$N; K=~/game-kirim
sudo nginx -t 2>/dev/null
sudo mkdir -p /var/www/$N /var/www/game-acme
sudo rsync -rt --delete --chown=root:root --chmod=Du=rwx,Dgo=rx,Fu=rw,Fgo=r $K/situs/ /var/www/$N/
pasang() {
  [ -e $A ] && sudo cp $A $K/lama.conf
  sudo cp "$1" $A; sudo ln -sfn $A $L
  if ! sudo nginx -t; then
    if [ -e $K/lama.conf ]; then sudo cp $K/lama.conf $A; else sudo rm -f $L $A; fi
    echo "Konfigurasi ditolak, dikembalikan"; exit 1
  fi
  sudo systemctl reload nginx
}
if ! sudo test -e /etc/letsencrypt/live/$N/fullchain.pem; then
  sed '/^server {/{x;s/^/x/;/^xx/{x;q};x}' $K/$N.conf | sed '$d' > $K/http.conf   # blok port 80 saja
  pasang $K/http.conf
  sudo certbot certonly --webroot -w /var/www/game-acme -d $N --non-interactive --deploy-hook "systemctl reload nginx"
fi
pasang $K/$N.conf
rm -rf $K
JAUH
echo "Selesai: https://game.agusp.id"

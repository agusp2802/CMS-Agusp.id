#!/bin/bash
# Memasang atau memperbarui penghubung di VPS. Jalankan dari folder ini: sudo bash pasang.sh
set -euo pipefail
id aguspai >/dev/null 2>&1 || useradd --system --create-home --home-dir /var/lib/aguspai --shell /usr/sbin/nologin aguspai
install -d -o aguspai -g aguspai -m 700 /var/lib/aguspai /var/lib/aguspai/kerja
[ -x /var/lib/aguspai/.local/bin/claude ] || sudo -u aguspai -H env -C /var/lib/aguspai bash -c 'curl -fsSL https://claude.ai/install.sh | bash -s stable'
install -D -m 644 -t /opt/agusp-ai server.mjs foto.mjs
install -m 755 agusp-ai-masuk /usr/local/bin/agusp-ai-masuk
install -m 644 agusp-ai.service /etc/systemd/system/agusp-ai.service
systemctl daemon-reload
systemctl enable agusp-ai
systemctl restart agusp-ai

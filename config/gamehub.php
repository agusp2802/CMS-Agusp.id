<?php

// Halaman game di subdomain sendiri. Alamat statisnya (game, klip, font) dipasang lewat gamehub/vps/pasang.sh.
return [
    'url' => rtrim((string) env('GAMEHUB_URL', 'https://game.agusp.id'), '/'),
];

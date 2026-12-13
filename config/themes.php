<?php

/*
| Daftar tema bawaan. Setiap tema bisa ditimpa per-situs lewat Admin → Tema
| (warna utama, font, sudut, tata letak beranda, mode gelap, dll).
*/
return [
    'fonts' => [
        'plus-jakarta-sans' => ['label' => 'Plus Jakarta Sans', 'family' => "'Plus Jakarta Sans'", 'weights' => '400,500,600,700,800'],
        'inter' => ['label' => 'Inter', 'family' => "'Inter'", 'weights' => '400,500,600,700,800'],
        'dm-sans' => ['label' => 'DM Sans', 'family' => "'DM Sans'", 'weights' => '400,500,700'],
        'space-grotesk' => ['label' => 'Space Grotesk', 'family' => "'Space Grotesk'", 'weights' => '400,500,600,700'],
        'manrope' => ['label' => 'Manrope', 'family' => "'Manrope'", 'weights' => '400,500,600,700,800'],
        'fraunces' => ['label' => 'Fraunces (serif)', 'family' => "'Fraunces'", 'weights' => '500,600,700'],
        'playfair-display' => ['label' => 'Playfair Display (serif)', 'family' => "'Playfair Display'", 'weights' => '500,600,700'],
        'lora' => ['label' => 'Lora (serif)', 'family' => "'Lora'", 'weights' => '500,600,700'],
        'poppins' => ['label' => 'Poppins', 'family' => "'Poppins'", 'weights' => '400,500,600,700'],
        'outfit' => ['label' => 'Outfit', 'family' => "'Outfit'", 'weights' => '400,500,600,700'],
        'sora' => ['label' => 'Sora', 'family' => "'Sora'", 'weights' => '400,500,600,700'],
        'ibm-plex-sans' => ['label' => 'IBM Plex Sans', 'family' => "'IBM Plex Sans'", 'weights' => '400,500,600,700'],
        'jetbrains-mono' => ['label' => 'JetBrains Mono', 'family' => "'JetBrains Mono'", 'weights' => '400,500,700'],
        'merriweather' => ['label' => 'Merriweather (serif)', 'family' => "'Merriweather'", 'weights' => '400,700'],
        'nunito' => ['label' => 'Nunito', 'family' => "'Nunito'", 'weights' => '400,600,700,800,900'],
        'dm-serif-display' => ['label' => 'DM Serif Display (serif)', 'family' => "'DM Serif Display'", 'weights' => '400'],
    ],

    'layouts' => [
        'magazine' => ['label' => 'Majalah', 'description' => 'Artikel unggulan besar di atas, lalu produk dan artikel terbaru dengan sidebar.'],
        'store' => ['label' => 'Toko', 'description' => 'Produk digital tampil paling depan, artikel di bawahnya.'],
        'minimal' => ['label' => 'Minimal', 'description' => 'Daftar artikel ringkas bergaya jurnal, fokus pada tulisan.'],
        'business' => ['label' => 'Bisnis', 'description' => 'Hero besar dengan statistik, profil singkat, topik unggulan, dan band angka — gaya landing page.'],
    ],

    'themes' => [
        'mentari' => [
            'name' => 'Mentari',
            'description' => 'Landing page hangat: krem lembut, oranye–amber, band indigo, dan kartu statistik melayang.',
            'primary' => '#f97316', 'accent' => '#fbbf24', 'ink' => '#2c2a5a', 'surface' => '#fff7ef',
            'font_body' => 'nunito', 'font_heading' => 'nunito',
            'radius' => 'pill', 'layout' => 'business', 'mode' => 'light',
        ],
        'prism' => [
            'name' => 'Prism',
            'description' => 'Modern dan cerah dengan gradasi indigo–fuchsia.',
            'primary' => '#6366f1', 'accent' => '#d946ef',
            'font_body' => 'plus-jakarta-sans', 'font_heading' => 'fraunces',
            'radius' => 'rounded', 'layout' => 'magazine', 'mode' => 'auto',
        ],
        'aurora' => [
            'name' => 'Aurora',
            'description' => 'Segar dan tenang, nuansa teal–hijau untuk produk SaaS.',
            'primary' => '#0d9488', 'accent' => '#22c55e',
            'font_body' => 'inter', 'font_heading' => 'manrope',
            'radius' => 'rounded', 'layout' => 'store', 'mode' => 'light',
        ],
        'noir' => [
            'name' => 'Noir',
            'description' => 'Gelap elegan dengan aksen amber, cocok untuk kreator.',
            'primary' => '#f59e0b', 'accent' => '#ef4444',
            'font_body' => 'dm-sans', 'font_heading' => 'space-grotesk',
            'radius' => 'soft', 'layout' => 'store', 'mode' => 'dark',
        ],
        'paper' => [
            'name' => 'Paper',
            'description' => 'Editorial klasik ala koran, serif tegas dan sudut tajam.',
            'primary' => '#b91c1c', 'accent' => '#0f172a',
            'font_body' => 'lora', 'font_heading' => 'playfair-display',
            'radius' => 'sharp', 'layout' => 'minimal', 'mode' => 'light',
        ],
        'sunset' => [
            'name' => 'Sunset',
            'description' => 'Hangat dan ramah, oranye–mawar dengan sudut membulat.',
            'primary' => '#ea580c', 'accent' => '#e11d48',
            'font_body' => 'manrope', 'font_heading' => 'manrope',
            'radius' => 'pill', 'layout' => 'magazine', 'mode' => 'light',
        ],
        'ocean' => [
            'name' => 'Ocean',
            'description' => 'Biru laut yang bersih dan tepercaya, cocok untuk teknologi.',
            'primary' => '#0284c7', 'accent' => '#06b6d4',
            'font_body' => 'inter', 'font_heading' => 'sora',
            'radius' => 'rounded', 'layout' => 'magazine', 'mode' => 'light',
        ],
        'forest' => [
            'name' => 'Forest',
            'description' => 'Hijau alami dan membumi dengan judul serif yang hangat.',
            'primary' => '#15803d', 'accent' => '#a16207',
            'font_body' => 'ibm-plex-sans', 'font_heading' => 'merriweather',
            'radius' => 'soft', 'layout' => 'minimal', 'mode' => 'light',
        ],
        'mono' => [
            'name' => 'Mono',
            'description' => 'Hitam-putih minimalis bergaya developer, huruf monospace.',
            'primary' => '#18181b', 'accent' => '#71717a',
            'font_body' => 'ibm-plex-sans', 'font_heading' => 'jetbrains-mono',
            'radius' => 'sharp', 'layout' => 'minimal', 'mode' => 'auto',
        ],
        'candy' => [
            'name' => 'Candy',
            'description' => 'Ceria dan playful, pink–ungu untuk kreator dan template.',
            'primary' => '#db2777', 'accent' => '#8b5cf6',
            'font_body' => 'poppins', 'font_heading' => 'poppins',
            'radius' => 'pill', 'layout' => 'store', 'mode' => 'light',
        ],
        'midnight' => [
            'name' => 'Midnight',
            'description' => 'Biru tengah malam dengan aksen cyan, futuristis untuk SaaS.',
            'primary' => '#6366f1', 'accent' => '#22d3ee',
            'font_body' => 'outfit', 'font_heading' => 'sora',
            'radius' => 'rounded', 'layout' => 'store', 'mode' => 'dark',
        ],
        'kopi' => [
            'name' => 'Kopi',
            'description' => 'Cokelat kopi yang hangat, elegan untuk blog personal.',
            'primary' => '#92400e', 'accent' => '#ca8a04',
            'font_body' => 'dm-sans', 'font_heading' => 'dm-serif-display',
            'radius' => 'soft', 'layout' => 'magazine', 'mode' => 'light',
        ],
    ],
];

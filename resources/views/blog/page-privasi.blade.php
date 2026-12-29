@extends('layouts.app', ['title' => 'Kebijakan Privasi', 'description' => 'Kebijakan privasi '.$site->site_name.': data apa saja yang dikumpulkan dari pembaca, untuk apa dipakai, dan cara menghubungi kami.'])

@section('content')
    <section class="container-x max-w-3xl pt-14 sm:pt-20">
        <h1 class="font-serif text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">Kebijakan Privasi</h1>
        <div class="mt-4 h-1 w-16 rounded-full bg-gradient-to-r from-brand-500 to-accent"></div>
        <div class="prose-blog mt-10">
            <p>{{ $site->site_name }} menghargai privasi pembaca. Halaman ini menjelaskan data apa yang kami kumpulkan dan bagaimana data tersebut digunakan.</p>
            <h2>Data yang dikumpulkan</h2>
            <ul>
                <li>Nama dan email yang kamu isi saat menulis komentar. Email tidak pernah ditampilkan secara publik.</li>
                <li>Cookie sesi untuk menjaga keamanan formulir dan menghitung jumlah pembaca artikel.</li>
                @if($site->store_enabled ?? true)<li>Nama, email, nomor telepon (opsional), catatan pesanan, dan bukti pembayaran saat kamu membuat akun atau membeli produk digital. Kata sandi disimpan dalam bentuk terenkripsi satu arah.</li>@endif
            </ul>
            <h2>Penggunaan data</h2>
            <p>Data hanya dipakai untuk menampilkan komentar, moderasi spam, @if($site->store_enabled ?? true)memproses pesanan, @endif{{ '' }}dan memahami artikel mana yang paling bermanfaat. Kami tidak menjual data pribadi kepada pihak mana pun.</p>
            @if(($site->store_enabled ?? true) && $site->midtrans_enabled)<p>Pembayaran daring diproses oleh Midtrans. Data yang dibutuhkan untuk transaksi diteruskan ke Midtrans sesuai kebijakan privasinya.</p>@endif
            @if($site->adsense_client)
                <h2 id="iklan">Iklan dan cookie pihak ketiga</h2>
                <p>Situs ini menampilkan iklan dari Google AdSense. Terkait iklan tersebut:</p>
                <ul>
                    <li>Vendor pihak ketiga, termasuk Google, memakai cookie untuk menayangkan iklan berdasarkan kunjungan kamu sebelumnya ke situs ini atau situs lain.</li>
                    <li>Cookie iklan memungkinkan Google dan mitranya menayangkan iklan berdasarkan kunjungan kamu ke situs ini dan situs lain di internet.</li>
                    <li>Kamu bisa menonaktifkan iklan yang dipersonalisasi di <a href="https://www.google.com/settings/ads" target="_blank" rel="noopener">Setelan Iklan Google</a>. Pilihan untuk vendor lain tersedia di <a href="https://www.aboutads.info" target="_blank" rel="noopener">www.aboutads.info</a>.</li>
                </ul>
                <p>Penjelasan Google tentang data yang diterimanya dari situs mitra ada di <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">Cara Google menggunakan informasi dari situs atau aplikasi yang menggunakan layanan kami</a>.</p>
            @endif
            <h2>Kontak</h2>
            <p>Pertanyaan seputar privasi dapat dikirim ke <a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a>.</p>
        </div>
    </section>
@endsection

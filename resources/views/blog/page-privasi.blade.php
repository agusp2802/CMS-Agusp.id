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
            </ul>
            <h2>Penggunaan data</h2>
            <p>Data hanya dipakai untuk menampilkan komentar, moderasi spam, dan memahami artikel mana yang paling bermanfaat. Kami tidak menjual data pribadi kepada pihak mana pun.</p>
            <h2>Kontak</h2>
            <p>Pertanyaan seputar privasi dapat dikirim ke <a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a>.</p>
        </div>
    </section>
@endsection

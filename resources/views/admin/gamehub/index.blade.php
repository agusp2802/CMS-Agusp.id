@extends('admin.layout', ['title' => 'Gamehub'])

@section('content')
@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $home = $pages->get(\App\Support\Gamehub::HOME);
    $plays = $pages->except(\App\Support\Gamehub::HOME);
    $max = max(1, $daily->max('visits'), $daily->max('plays'));
    $o = fn ($k) => old($k, $hub[$k]);
@endphp
<div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-sm text-slate-500">{{ $since ? 'Dihitung sejak '.\Illuminate\Support\Carbon::parse($since)->locale('id')->translatedFormat('d F Y').'. Hari berganti pukul 00.00 WIB.' : 'Belum ada kunjungan yang tercatat.' }}</p>
    <div class="flex flex-wrap gap-2">
        <a href="{{ \App\Support\Gamehub::url() }}" target="_blank" class="btn border border-slate-200 dark:border-slate-700">Lihat gamehub ↗</a>
        <a href="{{ route('admin.gamehub.games.create') }}" class="btn-primary">+ Game baru</a>
    </div>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['Kunjungan hari ini', $home?->today, 'halaman depan'],
        ['Main hari ini', $plays->sum('today'), 'semua game'],
        ['Total kunjungan', $home?->total, $n($home?->visitors).' pengunjung harian'],
        ['Total main', $plays->sum('total'), $n($plays->sum('visitors')).' pemain harian'],
    ] as [$label, $value, $note])
        <div class="card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">{{ $n($value) }}</p><p class="mt-1 text-xs text-slate-500">{{ $note }}</p></div>
    @endforeach
</div>

<div class="card mt-6 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="font-bold">30 hari terakhir</h3>
        <p class="flex gap-4 text-xs text-slate-500"><span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-sky-500"></i>Kunjungan halaman depan</span><span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-amber-500"></i>Game dimainkan</span></p>
    </div>
    <div class="mt-5 flex h-40 items-end gap-px sm:gap-1" role="img" aria-label="Kunjungan dan jumlah main per hari, 30 hari terakhir. Angkanya ada di tabel per hari.">
        @foreach($daily as $d)
            <div class="flex h-full flex-1 items-end gap-px" title="{{ $d['day']->locale('id')->translatedFormat('d M') }}: {{ $n($d['visits']) }} kunjungan, {{ $n($d['plays']) }} main">
                <div class="flex-1 rounded-t-sm bg-sky-500" style="height:{{ $d['visits'] ? max(2, $d['visits'] / $max * 100) : 0 }}%"></div>
                <div class="flex-1 rounded-t-sm bg-amber-500" style="height:{{ $d['plays'] ? max(2, $d['plays'] / $max * 100) : 0 }}%"></div>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex justify-between border-t border-slate-200 pt-2 text-xs text-slate-500 dark:border-slate-800"><span>{{ $daily->first()['day']->locale('id')->translatedFormat('d M') }}</span><span>Hari ini</span></div>
    <details class="mt-4 text-sm"><summary class="cursor-pointer font-semibold text-brand-600">Tabel per hari</summary>
        <div class="mt-3 max-h-80 overflow-auto"><table class="w-full text-sm">
            <thead class="text-left text-xs text-slate-500"><tr><th class="py-2">Tanggal</th><th class="py-2 text-right">Kunjungan</th><th class="py-2 text-right">Main</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($daily->reverse() as $d)<tr><td class="py-2">{{ $d['day']->locale('id')->translatedFormat('D, d M Y') }}</td><td class="py-2 text-right tabular-nums">{{ $n($d['visits']) }}</td><td class="py-2 text-right tabular-nums">{{ $n($d['plays']) }}</td></tr>@endforeach
            </tbody></table></div>
    </details>
</div>

<div class="card mt-6">
    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h3 class="font-bold">Game</h3><p class="mt-1 text-xs text-slate-500">Urutan di sini sama dengan urutan di halaman depan. “Main” dihitung setiap kali halaman game dibuka.</p></div>
    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($games as $game)
            @php($s = $pages->get($game->slug))
            <li class="flex flex-wrap items-center gap-4 px-5 py-4 {{ $game->is_visible ? '' : 'opacity-60' }}">
                <div class="flex flex-col">
                    @foreach(['naik' => ['↑', $loop->first, 'Naikkan'], 'turun' => ['↓', $loop->last, 'Turunkan']] as $dir => [$arrow, $off, $word])
                        <form method="POST" action="{{ route('admin.gamehub.games.move', $game) }}">@csrf @method('PATCH')<input type="hidden" name="arah" value="{{ $dir }}"><button class="grid h-8 w-9 place-items-center rounded-lg hover:bg-slate-100 disabled:opacity-30 dark:hover:bg-slate-800" aria-label="{{ $word }} {{ $game->name }}" @disabled($off)>{{ $arrow }}</button></form>
                    @endforeach
                </div>
                <div class="grid h-16 w-28 shrink-0 place-items-center rounded-xl p-2 text-center text-xs font-bold" style="background:{{ $game->color_bg }};color:{{ \App\Support\Gamehub::textOn($game->color_bg) }}">@if($game->logo)<img src="{{ \App\Support\Gamehub::url($game->logo) }}" alt="" class="max-h-12 max-w-full">@else{{ $game->name }}@endif</div>
                <div class="min-w-0 flex-1 basis-40">
                    <a href="{{ route('admin.gamehub.games.edit', $game) }}" class="font-semibold hover:text-brand-600">{{ $game->name }}</a>
                    @unless($game->is_visible)<span class="pill ml-1 bg-slate-100 text-slate-500">Disembunyikan</span>@endunless
                    <p class="text-xs text-slate-500">{{ count($game->clips ?? []) }} video · <a href="{{ $game->url }}" target="_blank" class="hover:text-brand-600">/{{ $game->slug }}/ ↗</a></p>
                </div>
                <dl class="flex gap-5 text-right text-sm">
                    @foreach(['today' => 'Hari ini', 'week' => '7 hari', 'month' => '30 hari', 'total' => 'Total'] as $k => $label)<div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-bold tabular-nums">{{ $n($s?->$k) }}</dd></div>@endforeach
                </dl>
                <div class="flex items-center gap-3 text-sm">
                    <form method="POST" action="{{ route('admin.gamehub.games.toggle', $game) }}">@csrf @method('PATCH')<button class="text-slate-500 hover:text-brand-600">{{ $game->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
                    <a href="{{ route('admin.gamehub.games.edit', $game) }}" class="font-semibold text-brand-600">Sunting</a>
                </div>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada game.</li>
        @endforelse
    </ul>
</div>

<form method="POST" action="{{ route('admin.gamehub.update') }}" enctype="multipart/form-data" class="card mt-6 p-6">
    @csrf @method('PUT')
    <h3 class="font-bold">Tampilan halaman depan</h3>
    <p class="mt-1 text-xs text-slate-500">Nama, teks, warna, dan video tiap game diatur lewat Sunting di daftar game.</p>
    <h4 class="mt-5 text-sm font-bold">Bagian pembuka</h4>
    <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium">Judul pembuka<input name="hero_title" value="{{ $o('hero_title') }}" maxlength="80" required class="input mt-1.5"></label>
        <label class="block text-sm font-medium">Tulisan tombol<input name="hero_button" value="{{ $o('hero_button') }}" maxlength="30" required class="input mt-1.5"></label>
        <label class="block text-sm font-medium sm:col-span-2">Penjelasan<textarea name="hero_text" rows="3" maxlength="400" class="input mt-1.5">{{ $o('hero_text') }}</textarea></label>
        @foreach(range(0, 2) as $i)
            <label class="block text-sm font-medium sm:col-span-2">Poin {{ $i + 1 }} (boleh kosong)<input name="hero_points[{{ $i }}]" value="{{ $o('hero_points')[$i] ?? '' }}" maxlength="80" class="input mt-1.5"></label>
        @endforeach
        <div class="sm:col-span-2">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="hero_video_on" value="1" @checked($errors->any() ? old('hero_video_on') : $hub['hero_video_on'])> Tampilkan video cuplikan</label>
            <label class="mt-3 block text-sm font-medium">Ganti video cuplikan (boleh kosong)<input type="file" name="hero_video" accept="video/mp4,video/webm" class="input mt-1.5"></label>
            <p class="mt-1 text-xs text-slate-500">Mendatar 16:9, MP4 H.264, maksimal {{ \App\Support\Gamehub::MAX_VIDEO_MB }} MB. Diputar tanpa suara, pengunjung bisa menyalakan suaranya.</p>
            @if($hub['hero_video'])<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="reset_hero_video" value="1"> Kembalikan cuplikan bawaan</label>@endif
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium">Ganti gambar pembuka (boleh kosong)<input type="file" name="hero_image" accept="image/png,image/jpeg,image/webp" class="input mt-1.5"></label>
            <p class="mt-1 text-xs text-slate-500">Paling pas PNG transparan yang lebar. Gambar bawaannya becak dan gerobak dari kedua game. Gambar buatanmu tampil saat video cuplikan dimatikan.</p>
            @if($hub['hero_image'])
                <div class="mt-3 flex flex-wrap items-center gap-4"><span class="rounded-xl p-3" style="background:{{ $hub['color_header'] }}"><img src="{{ \App\Support\Gamehub::url($hub['hero_image']) }}" alt="Gambar pembuka sekarang" class="h-20"></span><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reset_hero_image" value="1"> Kembalikan gambar bawaan</label></div>
            @endif
        </div>
    </div>
    <h4 class="mt-6 text-sm font-bold">Umum</h4>
    <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium">Nama situs<input name="brand" value="{{ $o('brand') }}" maxlength="40" required class="input mt-1.5"></label>
        <label class="block text-sm font-medium">Judul di tab dan Google<input name="title" value="{{ $o('title') }}" maxlength="70" required class="input mt-1.5"></label>
        <label class="block text-sm font-medium sm:col-span-2">Keterangan di Google dan saat dibagikan<textarea name="description" rows="2" maxlength="200" required class="input mt-1.5">{{ $o('description') }}</textarea></label>
        <label class="block text-sm font-medium sm:col-span-2">Teks bagian bawah<input name="footer" value="{{ $o('footer') }}" maxlength="200" class="input mt-1.5"></label>
        <label class="block text-sm font-medium">Warna bagian atas<input type="color" name="color_header" value="{{ $o('color_header') }}" class="mt-1.5 block h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-transparent p-1 dark:border-slate-700"></label>
        <label class="block text-sm font-medium">Warna bagian bawah<input type="color" name="color_footer" value="{{ $o('color_footer') }}" class="mt-1.5 block h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-transparent p-1 dark:border-slate-700"></label>
    </div>
    <button class="btn-primary mt-5">Simpan tampilan</button>
</form>
@endsection

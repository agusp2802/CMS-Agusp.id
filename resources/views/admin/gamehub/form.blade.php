@extends('admin.layout', ['title' => $game->exists ? $game->name : 'Game baru'])

@section('content')
@php
    use App\Support\Gamehub;
    $new = ! $game->exists;
    $uploaded = ! $new && Gamehub::hasUpload($game);
    $color = 'mt-1.5 block h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-transparent p-1 dark:border-slate-700';
@endphp
<a href="{{ route('admin.gamehub.index') }}" class="text-sm font-semibold text-brand-600">← Gamehub</a>
<form id="game-form" method="POST" enctype="multipart/form-data" action="{{ $new ? route('admin.gamehub.games.store') : route('admin.gamehub.games.update', $game) }}" class="mt-4 space-y-6">
    @csrf @unless($new) @method('PUT') @endunless
    <div class="card p-6">
        <h3 class="font-bold">Teks dan warna</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium">Nama game<input name="name" value="{{ old('name', $game->name) }}" maxlength="60" required class="input mt-1.5"></label>
            @if($new)
                <label class="block text-sm font-medium">Alamat (boleh kosong)<input name="slug" value="{{ old('slug') }}" maxlength="40" placeholder="dibuat dari nama game" class="input mt-1.5" autocomplete="off"><span class="mt-1 block text-xs font-normal text-slate-500">{{ Gamehub::url() }}<b>alamat</b>/ · tidak bisa diganti setelah disimpan</span></label>
            @else
                <div class="text-sm font-medium">Alamat<a href="{{ $game->url }}" target="_blank" class="mt-3 block break-all font-normal text-brand-600">{{ $game->url }} ↗</a></div>
            @endif
            <label class="block text-sm font-medium sm:col-span-2">Keterangan<textarea name="description" rows="3" maxlength="300" class="input mt-1.5">{{ old('description', $game->description) }}</textarea></label>
            <label class="block text-sm font-medium">Tulisan tombol<input name="button" value="{{ old('button', $game->button) }}" maxlength="30" required class="input mt-1.5"></label>
            <div class="grid grid-cols-2 gap-4">
                <label class="block text-sm font-medium">Warna latar<input type="color" name="color_bg" value="{{ old('color_bg', $game->color_bg) }}" class="{{ $color }}"></label>
                <label class="block text-sm font-medium">Warna tombol<input type="color" name="color_button" value="{{ old('color_button', $game->color_button) }}" class="{{ $color }}"></label>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium">{{ $game->logo ? 'Ganti logo' : 'Logo (boleh kosong)' }}<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="input mt-1.5"></label>
                <p class="mt-1 text-xs text-slate-500">PNG transparan paling pas. Tanpa logo, nama gamenya yang tampil.</p>
                @if($game->logo)
                    <div class="mt-3 flex flex-wrap items-center gap-4"><span class="rounded-xl p-3" style="background:{{ $game->color_bg }}"><img src="{{ Gamehub::url($game->logo) }}" alt="Logo sekarang" class="h-16"></span><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1"> Hapus logo</label></div>
                @endif
            </div>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="font-bold">File game</h3>
        @unless($new)<p class="mt-2 text-sm text-slate-500">{{ $uploaded ? 'Sekarang memakai file yang diunggah dari sini.' : ($game->is_builtin ? 'Sekarang memakai versi bawaan.' : 'File game belum ada.') }}</p>@endunless
        <label class="mt-4 block text-sm font-medium">{{ $new ? 'Pilih file' : 'Ganti dengan versi baru (boleh kosong)' }}<input type="file" name="file" accept=".html,.htm,.zip" data-max="{{ Gamehub::MAX_GAME_MB }}" @required($new) class="input mt-1.5"></label>
        <p class="mt-2 text-xs text-slate-500">Satu file HTML, atau ZIP yang berisi index.html beserta gambar dan suaranya. Maksimal {{ Gamehub::MAX_GAME_MB }} MB. Unggah hanya game yang kamu percaya, karena isinya berjalan di game.agusp.id.</p>
    </div>

    <div class="card p-6">
        <h3 class="font-bold">Video gameplay</h3>
        <p class="mt-1 text-xs text-slate-500">Tampil tanpa suara dan berulang, urutannya dari atas ke bawah. Paling pas tegak 4:5 (576×720), sekitar 8 detik, MP4 H.264, di bawah 3 MB supaya halaman cepat. Batasnya {{ Gamehub::MAX_VIDEO_MB }} MB per video.</p>
        <ul data-clips class="mt-4 space-y-3">
            @foreach($game->clips ?? [] as $clip)
                @include('admin.gamehub.clip', ['id' => $clip['id'], 'clip' => $clip])
            @endforeach
        </ul>
        <button type="button" data-add class="btn mt-4 border border-slate-200 dark:border-slate-700">+ Tambah video</button>
    </div>
    <p data-problem role="alert" class="hidden text-sm font-semibold text-rose-600"></p>
    <button class="btn-primary" data-save>{{ $new ? 'Tambah game' : 'Simpan' }}</button>
</form>
<template data-clip-template>@include('admin.gamehub.clip', ['id' => '__ID__', 'clip' => null])</template>

@unless($new)
    <div class="mt-8 flex flex-wrap gap-6 text-sm">
        @if($game->is_builtin && $uploaded)
            <form method="POST" action="{{ route('admin.gamehub.games.restore', $game) }}" onsubmit="return confirm('Hapus file unggahan dan kembali ke versi bawaan?')">@csrf @method('DELETE')<button class="font-semibold text-rose-600">Kembali ke versi bawaan</button></form>
        @endif
        @unless($game->is_builtin)
            <form method="POST" action="{{ route('admin.gamehub.games.destroy', $game) }}" onsubmit="return confirm('Hapus game ini beserta file dan videonya? Ini tidak bisa dibatalkan.')">@csrf @method('DELETE')<button class="font-semibold text-rose-600">Hapus game</button></form>
        @endunless
    </div>
@endunless
@endsection

@push('scripts')
<script>
{
    const form = document.getElementById('game-form'), list = form.querySelector('[data-clips]'), problem = form.querySelector('[data-problem]');
    const template = document.querySelector('[data-clip-template]').innerHTML, MB = 1048576, TOTAL = 72;
    const say = text => { problem.textContent = text; problem.classList.toggle('hidden', !text); };
    let waiting = 0;
    form.querySelector('[data-add]').onclick = () => {
        if (list.children.length >= {{ Gamehub::MAX_CLIPS }}) return say('Maksimal {{ Gamehub::MAX_CLIPS }} video per game.');
        list.insertAdjacentHTML('beforeend', template.replaceAll('__ID__', 'baru' + Date.now().toString(36)));
        list.lastElementChild.querySelector('input[type=text]').focus();
    };
    list.addEventListener('click', e => {
        const act = e.target.closest('[data-act]')?.dataset.act, li = e.target.closest('li'); if (!act) return;
        if (act === 'up') li.previousElementSibling?.before(li); else if (act === 'down') li.nextElementSibling?.after(li); else li.remove();
    });
    // Gambar sampul diambil dari video di browser, jadi server tidak perlu mengolah video.
    list.addEventListener('change', async e => {
        const input = e.target; if (input.type !== 'file' || !input.files[0]) return; say('');
        const li = input.closest('li'), file = input.files[0], show = li.querySelector('video'), poster = li.querySelector('[data-poster]'); poster.value = '';
        if (file.size > {{ Gamehub::MAX_VIDEO_MB }} * MB) { input.value = ''; return say('Video ini ' + Math.ceil(file.size / MB) + ' MB. Batasnya {{ Gamehub::MAX_VIDEO_MB }} MB.'); }
        waiting++;
        try {
            const url = URL.createObjectURL(file), v = document.createElement('video'); v.muted = true; v.playsInline = true; v.preload = 'auto'; v.src = url;
            await new Promise((ok, no) => { v.onloadeddata = ok; v.onerror = no; setTimeout(no, 15000); });
            await new Promise(ok => { v.onseeked = ok; v.currentTime = Math.min(.1, v.duration / 2 || 0); setTimeout(ok, 3000); });
            const c = document.createElement('canvas'), w = Math.min(576, v.videoWidth); c.width = w; c.height = Math.round(v.videoHeight * w / v.videoWidth);
            c.getContext('2d').drawImage(v, 0, 0, c.width, c.height); poster.value = c.toDataURL('image/jpeg', .85);
            show.removeAttribute('poster'); show.src = url; show.play().catch(() => {});
        } catch { input.value = ''; say('Browser tidak bisa memutar video ini. Simpan ulang sebagai MP4 (H.264), lalu pilih lagi.'); }
        waiting--;
    });
    form.addEventListener('submit', e => {
        const files = [...form.querySelectorAll('input[type=file]')].flatMap(i => [...i.files]), game = form.querySelector('[data-max]'), total = files.reduce((n, f) => n + f.size, 0) / MB;
        const wrong = waiting ? 'Tunggu sampul videonya selesai dibuat.' : game.files[0]?.size > game.dataset.max * MB ? 'File game melebihi ' + game.dataset.max + ' MB.' : total > TOTAL ? 'Total unggahan ' + Math.ceil(total) + ' MB. Simpan bertahap, maksimal ' + TOTAL + ' MB sekali simpan.' : '';
        if (wrong) { e.preventDefault(); return say(wrong); }
        const b = form.querySelector('[data-save]'); b.disabled = true; if (total) b.textContent = 'Mengunggah…';
    });
}
</script>
@endpush

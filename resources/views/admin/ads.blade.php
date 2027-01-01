@extends('admin.layout', ['title' => 'Iklan'])

@section('content')
@php
    $f = fn ($k) => old($k, $setting->$k);
    // Saklar yang dimatikan tidak dikirim form, jadi setelah isian ditolak old() kosong berarti mati.
    $on = fn ($k) => $errors->any() ? (bool) old($k) : $setting->$k !== false;
    $units = [
        'article' => ['Iklan di dalam artikel', 'Di AdSense pilih jenis “Iklan dalam artikel”.'],
        'end' => ['Iklan di akhir artikel', 'Di AdSense pilih jenis “Iklan display”.'],
    ];
    $pill = fn ($ok) => $ok ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500';
@endphp
<form method="POST" action="{{ route('admin.ads.update') }}" class="space-y-6">
    @csrf @method('PUT')
    <div class="card p-6">
        <h3 class="font-bold">Status</h3>
        <div class="mt-4 space-y-2 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-3"><span>ID penerbit</span><span class="pill {{ $pill($setting->adsense_client) }}">{{ $setting->adsense_client ?: 'Belum diisi' }}</span></div>
            @foreach($units as $unit => [$label, $hint])
                @php($active = \App\Support\Adsense::activeSlot($setting, $unit))
                <div class="flex flex-wrap items-center justify-between gap-3"><span>{{ $label }}</span><span class="pill {{ $pill($active) }}">{{ $active ? 'Aktif · slot '.$active : ($setting->{"adsense_slot_{$unit}"} ? 'Mati' : 'Slot belum diisi') }}</span></div>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-3"><span>ads.txt</span>
                @if($setting->adsense_client)<a href="{{ route('ads.txt') }}" target="_blank" class="font-semibold text-brand-600">Lihat ads.txt ↗</a>@else<span class="pill {{ $pill(false) }}">Belum ada</span>@endif
            </div>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="font-bold">Umum</h3>
        <label class="mt-4 block text-sm font-medium">ID penerbit<input name="adsense_client" value="{{ $f('adsense_client') }}" placeholder="pub-0000000000000000" class="input mt-1.5" autocomplete="off">
            @error('adsense_client')<span class="mt-1 block text-sm font-normal text-rose-600">{{ $message }}</span>@enderror
        </label>
        <p class="mt-2 text-xs text-slate-500">Memasang skrip AdSense, ads.txt, dan bagian iklan di Kebijakan Privasi. Mengosongkannya mematikan semuanya.</p>
        <label class="mt-4 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="adsense_units_enabled" value="1" @checked($on('adsense_units_enabled'))> Tampilkan unit iklan</label>
        <p class="mt-2 text-xs text-slate-500">Saklar utama. Jika dimatikan, unit di bawah ini hilang dari artikel, tetapi skrip verifikasi dan ads.txt tetap terpasang. Iklan otomatis diatur dari dashboard AdSense, bukan di sini.</p>
    </div>

    @foreach($units as $unit => [$label, $hint])
        @php($slot = "adsense_slot_{$unit}")
        <div class="card p-6">
            <h3 class="font-bold">{{ $label }}</h3>
            <label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="adsense_{{ $unit }}_enabled" value="1" @checked($on("adsense_{$unit}_enabled"))> Aktif</label>
            <label class="mt-4 block text-sm font-medium">Kode unit iklan atau nomor slot
                <textarea name="{{ $slot }}" rows="4" class="input mt-1.5 font-mono text-xs" placeholder="Tempel seluruh kode dari AdSense, atau nomor slotnya saja, mis. 1234567890" autocomplete="off" spellcheck="false">{{ $f($slot) }}</textarea>
                @error($slot)<span class="mt-1 block text-sm font-normal text-rose-600">{{ $message }}</span>@enderror
            </label>
            <p class="mt-2 text-xs text-slate-500">{{ $hint }} Yang disimpan hanya nomor slotnya.</p>
            @if($unit === 'article')
                <label class="mt-4 block text-sm font-medium">Posisi
                    <select name="adsense_article_position" class="input mt-1.5">
                        @foreach(range(1, \App\Support\Adsense::MAX_POSITION) as $n)
                            <option value="{{ $n }}" @selected((int) ($f('adsense_article_position') ?? \App\Support\Adsense::DEFAULT_POSITION) === $n)>Setelah paragraf ke-{{ $n }}</option>
                        @endforeach
                    </select>
                    @error('adsense_article_position')<span class="mt-1 block text-sm font-normal text-rose-600">{{ $message }}</span>@enderror
                </label>
                <p class="mt-2 text-xs text-slate-500">Artikel dengan kurang dari 6 paragraf tidak disisipi iklan. Jika artikel lebih pendek dari posisi ini, iklan tampil sebelum paragraf terakhir.</p>
            @endif
        </div>
    @endforeach

    <div class="card p-6">
        <h3 class="font-bold">Panduan singkat</h3>
        <ul class="mt-4 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
            <li>Buat unit di AdSense: <b>Iklan → Per unit iklan</b>, pilih jenisnya, beri nama, lalu salin kodenya ke sini.</li>
            <li>Iklan baru tampil setelah Google menyetujui situsmu. Sebelum itu tempat iklan disembunyikan.</li>
            <li>Jangan mengklik iklan di situs sendiri. Google bisa menangguhkan akun AdSense.</li>
        </ul>
    </div>
    <button class="btn-primary">Simpan pengaturan iklan</button>
</form>
@endsection

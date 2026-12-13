@extends('admin.layout', ['title' => 'Tema'])

@section('content')
@php($o = $theme->options)
<div class="space-y-8">
    {{-- Galeri tema --}}
    <section>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h2 class="text-lg font-bold">Pilih tema <span class="text-sm font-normal text-slate-500">({{ count($themes) }} tersedia)</span></h2><p class="text-sm text-slate-500">Mengganti tema memakai gaya bawaannya. Pengumuman dan susunan beranda tetap disimpan.</p></div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="document.getElementById('upload-panel').classList.toggle('hidden')" class="btn-primary">⬆ Unggah tema</button>
                <a href="{{ route('admin.themes.export') }}" class="btn border border-slate-200 dark:border-slate-700" title="Unduh tema aktif + kustomisasi sebagai paket ZIP">⬇ Ekspor tema aktif</a>
                <a href="{{ route('home') }}" target="_blank" class="btn border border-slate-200 dark:border-slate-700">Lihat situs ↗</a>
            </div>
        </div>

        <div id="upload-panel" class="card mt-5 {{ $errors->has('theme_zip') ? '' : 'hidden' }} p-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('admin.themes.upload') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <h3 class="font-bold">Pasang tema dari file ZIP</h3>
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 px-6 py-10 text-center transition hover:border-brand-500 hover:bg-brand-50 dark:border-slate-700 dark:hover:bg-brand-500/5">
                        <span class="text-3xl">🎨</span>
                        <span class="text-sm font-semibold" data-filename>Pilih atau seret file .zip ke sini</span>
                        <span class="text-xs text-slate-500">Maks. 10 MB</span>
                        <input type="file" name="theme_zip" accept=".zip,application/zip" required class="sr-only" onchange="this.closest('label').querySelector('[data-filename]').textContent = this.files[0]?.name || ''">
                    </label>
                    @error('theme_zip')<p class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-300">{{ $message }}</p>@enderror
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="activate" value="1" checked> Langsung aktifkan setelah dipasang</label>
                    <button class="btn-primary">Pasang tema</button>
                </form>
                <div class="rounded-2xl bg-slate-50 p-5 text-sm dark:bg-slate-800/50">
                    <h3 class="font-bold">Format paket tema</h3>
                    <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-900 p-4 text-xs leading-6 text-slate-100">nama-tema.zip
├── theme.json    ← wajib (nama, warna, font, tata letak)
├── style.css     ← opsional, CSS tambahan
├── preview.png   ← opsional, gambar pratinjau
└── assets/       ← opsional, gambar & font</pre>
                    <p class="mt-3 text-slate-600 dark:text-slate-400">Demi keamanan, paket tidak boleh berisi file PHP, Blade, atau JavaScript. Mengunggah tema dengan <code>key</code> yang sama akan memperbarui tema tersebut.</p>
                    <a href="{{ route('admin.themes.sample') }}" class="btn mt-4 border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">⬇ Unduh contoh paket (Neon)</a>
                </div>
            </div>
        </div>

        @if($hiddenThemes)
            <div class="mt-5 flex flex-wrap items-center gap-2 rounded-xl border border-dashed border-slate-300 px-4 py-3 text-sm dark:border-slate-700">
                <span class="text-slate-500">Tema bawaan yang dihapus:</span>
                @foreach($hiddenThemes as $hk => $hn)
                    <form method="POST" action="{{ route('admin.themes.restore') }}">@csrf <input type="hidden" name="theme" value="{{ $hk }}"><button class="pill bg-slate-100 text-slate-700 hover:bg-brand-50 hover:text-brand-700 dark:bg-slate-800 dark:text-slate-300" title="Pulihkan {{ $hn }}">↺ {{ $hn }}</button></form>
                @endforeach
                @if(count($hiddenThemes) > 1)
                    <form method="POST" action="{{ route('admin.themes.restore') }}" class="ml-auto">@csrf<button class="text-xs font-semibold text-brand-600 hover:underline">Pulihkan semua</button></form>
                @endif
            </div>
        @endif

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach($themes as $key => $t)
                @php($active = $theme->key === $key)
                <div class="card overflow-hidden {{ $active ? 'ring-2 ring-brand-500' : '' }}">
                    @php($preview = ! $t['builtin'] ? \App\Support\ThemeRepository::previewPath($key) : null)
                    @if($preview)
                    <div class="relative h-36 bg-slate-100 dark:bg-slate-800">
                        <img src="{{ route('theme.asset', ['key' => $key, 'path' => $preview]) }}" alt="Pratinjau {{ $t['name'] }}" class="h-full w-full object-cover">
                        @if($active)<span class="pill absolute right-3 top-3 bg-brand-600 text-white">Aktif</span>@endif
                    </div>
                    @else
                    <div class="relative h-36 p-4" style="background: {{ $t['mode'] === 'dark' ? '#0b1120' : '#f8fafc' }}">
                        <div class="flex items-center gap-1.5"><span class="h-4 w-4 rounded" style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['accent'] }})"></span><span class="h-2 w-12 rounded {{ $t['mode'] === 'dark' ? 'bg-slate-700' : 'bg-slate-300' }}"></span></div>
                        <div class="mt-3 grid grid-cols-3 gap-1.5">
                            <div class="col-span-2 h-14 {{ ['sharp' => 'rounded-sm', 'soft' => 'rounded-md', 'rounded' => 'rounded-lg', 'pill' => 'rounded-2xl'][$t['radius']] }}" style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['accent'] }})"></div>
                            <div class="space-y-1.5"><div class="h-6 {{ ['sharp' => 'rounded-sm', 'soft' => 'rounded', 'rounded' => 'rounded-md', 'pill' => 'rounded-xl'][$t['radius']] }} {{ $t['mode'] === 'dark' ? 'bg-slate-800' : 'bg-white shadow-sm' }}"></div><div class="h-6 {{ ['sharp' => 'rounded-sm', 'soft' => 'rounded', 'rounded' => 'rounded-md', 'pill' => 'rounded-xl'][$t['radius']] }} {{ $t['mode'] === 'dark' ? 'bg-slate-800' : 'bg-white shadow-sm' }}"></div></div>
                        </div>
                        <div class="mt-2 h-2 w-20 rounded" style="background: {{ $t['primary'] }}"></div>
                        @if($active)<span class="pill absolute right-3 top-3 bg-brand-600 text-white">Aktif</span>@endif
                    </div>
                    @endif
                    <div class="p-4">
                        <p class="flex items-center gap-2 font-bold">{{ $t['name'] }} @unless($t['builtin'])<span class="pill bg-amber-50 text-[10px] text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">Unggahan</span>@endunless</p>
                        @unless($t['builtin'])@if($t['author'] || $t['version'])<p class="text-[11px] text-slate-400">{{ $t['author'] }}{{ $t['author'] && $t['version'] ? ' · ' : '' }}{{ $t['version'] ? 'v'.$t['version'] : '' }}</p>@endif @endunless
                        <p class="mt-1 min-h-[40px] text-xs text-slate-500">{{ $t['description'] }}</p>
                        <p class="mt-2 text-[11px] text-slate-400">{{ \App\Support\Theme::font($t['font_heading'])['label'] }} · {{ $layouts[$t['layout']]['label'] }} · {{ ['auto' => 'Auto', 'light' => 'Terang', 'dark' => 'Gelap'][$t['mode']] }}</p>
                        <form method="POST" action="{{ route('admin.themes.activate') }}" class="mt-3">
                            @csrf <input type="hidden" name="theme" value="{{ $key }}">
                            <button class="btn w-full py-2 {{ $active ? 'border border-slate-200 text-slate-500 dark:border-slate-700' : 'bg-slate-900 text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900' }}" @disabled($active)>{{ $active ? 'Sedang dipakai' : 'Aktifkan' }}</button>
                        </form>
                        @unless($active)
                            <form method="POST" action="{{ route('admin.themes.destroy', $key) }}" class="mt-2 text-center"
                                  onsubmit="return confirm(@js($t['builtin'] ? 'Hapus tema '.$t['name'].' dari galeri? Tema bawaan bisa dipulihkan lagi nanti.' : 'Hapus permanen tema '.$t['name'].'? File tema akan dihapus dan tidak bisa dikembalikan.'))">
                                @csrf @method('DELETE')<button class="text-xs text-rose-600 hover:underline">Hapus tema</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Kustomisasi + pratinjau --}}
    <section class="grid gap-6 2xl:grid-cols-[440px_1fr]">
        <form method="POST" action="{{ route('admin.themes.update') }}" class="space-y-5" id="theme-form">
            @csrf @method('PUT')
            <div class="card space-y-4 p-5">
                <h3 class="font-bold">Kustomisasi “{{ $themes[$theme->key]['name'] ?? $theme->key }}”</h3>
                @php($fontOptions = $fonts + collect([$o['font_body'], $o['font_heading']])->reject(fn ($f) => isset($fonts[$f]))->mapWithKeys(fn ($f) => [$f => \App\Support\Theme::font($f)])->all())
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-sm font-medium">Warna utama<div class="mt-1.5 flex items-center gap-2"><input type="color" name="primary" value="{{ $o['primary'] }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-200"><code class="text-xs">{{ $o['primary'] }}</code></div></label>
                    <label class="text-sm font-medium">Warna aksen<div class="mt-1.5 flex items-center gap-2"><input type="color" name="accent" value="{{ $o['accent'] }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-200"><code class="text-xs">{{ $o['accent'] }}</code></div></label>
                    <label class="text-sm font-medium">Warna gelap <span class="text-xs font-normal text-slate-500">(judul & band)</span><div class="mt-1.5 flex items-center gap-2"><input type="color" name="ink" value="{{ $o['ink'] ?? '#0f172a' }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-200"><code class="text-xs">{{ $o['ink'] ?? '#0f172a' }}</code></div></label>
                    <label class="text-sm font-medium">Latar halaman <span class="text-xs font-normal text-slate-500">(mode terang)</span><input name="surface" value="{{ $o['surface'] ?? '' }}" placeholder="#f8fafc (kosong = bawaan)" pattern="#[0-9A-Fa-f]{6}" class="input mt-1.5"></label>
                    <label class="text-sm font-medium">Font judul<select name="font_heading" class="input mt-1.5">@foreach($fontOptions as $k => $f)<option value="{{ $k }}" @selected($o['font_heading'] === $k)>{{ $f['label'] }}</option>@endforeach</select></label>
                    <label class="text-sm font-medium">Font isi<select name="font_body" class="input mt-1.5">@foreach($fontOptions as $k => $f)<option value="{{ $k }}" @selected($o['font_body'] === $k)>{{ $f['label'] }}</option>@endforeach</select></label>
                    <label class="text-sm font-medium">Sudut<select name="radius" class="input mt-1.5">@foreach(['sharp' => 'Tajam', 'soft' => 'Halus', 'rounded' => 'Membulat', 'pill' => 'Sangat bulat'] as $k => $l)<option value="{{ $k }}" @selected($o['radius'] === $k)>{{ $l }}</option>@endforeach</select></label>
                    <label class="text-sm font-medium">Mode warna<select name="mode" class="input mt-1.5">@foreach(['auto' => 'Ikuti perangkat', 'light' => 'Terang', 'dark' => 'Gelap'] as $k => $l)<option value="{{ $k }}" @selected($o['mode'] === $k)>{{ $l }}</option>@endforeach</select></label>
                </div>
            </div>

            <div class="card space-y-3 p-5">
                <h3 class="font-bold">Tata letak beranda</h3>
                @foreach($layouts as $k => $l)
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-3 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:border-slate-700 dark:has-[:checked]:bg-brand-500/10">
                        <input type="radio" name="layout" value="{{ $k }}" @checked($o['layout'] === $k) class="mt-1">
                        <span><span class="block text-sm font-semibold">{{ $l['label'] }}</span><span class="text-xs text-slate-500">{{ $l['description'] }}</span></span>
                    </label>
                @endforeach
            </div>

            <div class="card space-y-3 p-5">
                <h3 class="font-bold">Bagian beranda</h3>
                <p class="text-xs text-slate-500">Centang untuk menampilkan, pakai panah untuk mengatur urutan.</p>
                @php($order = array_merge($theme->sections(), array_diff(array_keys(\App\Support\Theme::SECTIONS), $theme->sections())))
                <ul data-sections class="space-y-2">
                    @foreach($order as $key)
                        <li data-key="{{ $key }}" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700">
                            <input type="checkbox" name="sections[]" value="{{ $key }}" @checked($theme->has($key))>
                            <span class="flex-1 text-sm">{{ \App\Support\Theme::SECTIONS[$key] }}</span>
                            <button type="button" data-up class="grid h-7 w-7 place-items-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">↑</button>
                            <button type="button" data-down class="grid h-7 w-7 place-items-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">↓</button>
                        </li>
                    @endforeach
                </ul>
                <input type="hidden" name="order" value="{{ implode(',', $order) }}">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_popular" value="1" @checked($o['show_popular'] ?? true)> Tampilkan sidebar “Paling banyak dibaca”</label>
            </div>

            <details class="card p-5" @if(! empty($o['custom_css'])) open @endif>
                <summary class="cursor-pointer font-bold">CSS kustom <span class="text-xs font-normal text-slate-500">(lanjutan)</span></summary>
                <p class="mt-3 text-xs text-slate-500">Dimuat paling akhir, jadi bisa menimpa gaya apa pun. Variabel tersedia: <code>--brand</code>, <code>--accent</code>, <code>--font-sans</code>, <code>--font-serif</code>. CSS ini ikut terekspor dan direset saat ganti tema.</p>
                <textarea name="custom_css" rows="8" spellcheck="false" class="input mt-3 font-mono text-xs" placeholder=".card { border-width: 2px; }">{{ $o['custom_css'] ?? '' }}</textarea>
            </details>

            <details class="card p-5" @if(($o['layout'] ?? '') === 'business') open @endif>
                <summary class="cursor-pointer font-bold">Konten tata letak Bisnis <span class="text-xs font-normal text-slate-500">(hero & tentang)</span></summary>
                <p class="mt-3 text-xs text-slate-500">Kosongkan untuk memakai data situs (tagline, deskripsi, teks footer). Angka statistik selalu diambil otomatis dari artikel, kategori, dan produk.</p>
                <div class="mt-3 space-y-3">
                    <input name="hero_badge" value="{{ $o['hero_badge'] ?? '' }}" maxlength="60" placeholder="Label kecil, mis. Blog & produk digital" class="input">
                    <input name="hero_title" value="{{ $o['hero_title'] ?? '' }}" maxlength="120" placeholder="Judul hero (bawaan: tagline situs)" class="input">
                    <textarea name="hero_text" rows="2" maxlength="300" placeholder="Paragraf hero (bawaan: deskripsi situs)" class="input">{{ $o['hero_text'] ?? '' }}</textarea>
                    <input name="hero_image" value="{{ $o['hero_image'] ?? '' }}" maxlength="255" placeholder="Foto hero: https://… atau /storage/… (opsional)" class="input">
                    <input name="about_title" value="{{ $o['about_title'] ?? '' }}" maxlength="120" placeholder="Judul bagian Tentang" class="input">
                    <textarea name="about_text" rows="3" maxlength="600" placeholder="Teks bagian Tentang (bawaan: teks footer)" class="input">{{ $o['about_text'] ?? '' }}</textarea>
                </div>
            </details>

            <div class="card space-y-3 p-5">
                <h3 class="font-bold">Bilah pengumuman</h3>
                <input name="announcement" value="{{ $o['announcement'] ?? '' }}" maxlength="160" placeholder="mis. 🎉 Diskon 30% semua template sampai akhir bulan!" class="input">
                <input name="announcement_url" value="{{ $o['announcement_url'] ?? '' }}" placeholder="Tautan (opsional), mis. /produk" class="input">
            </div>

            <div class="flex gap-3">
                <button class="btn-primary flex-1">Simpan tampilan</button>
                <button form="reset-theme" class="btn border border-slate-200 dark:border-slate-700" onclick="return confirm('Kembalikan semua kustomisasi ke bawaan tema?')">Reset</button>
            </div>
        </form>
        <form id="reset-theme" method="POST" action="{{ route('admin.themes.reset') }}">@csrf</form>

        <div class="card hidden overflow-hidden 2xl:block">
            <div class="flex items-center gap-2 border-b border-slate-200 px-4 py-2.5 dark:border-slate-800">
                <span class="h-3 w-3 rounded-full bg-rose-400"></span><span class="h-3 w-3 rounded-full bg-amber-400"></span><span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                <span class="ml-3 flex-1 truncate rounded-lg bg-slate-100 px-3 py-1 text-xs text-slate-500 dark:bg-slate-800">{{ route('home') }}</span>
                <button type="button" onclick="document.getElementById('preview').contentWindow.location.reload()" class="text-xs font-semibold text-brand-600">Muat ulang</button>
            </div>
            <iframe id="preview" src="{{ route('home') }}" class="h-[900px] w-full" title="Pratinjau situs"></iframe>
        </div>
    </section>
</div>

@push('scripts')
<script>
    const list = document.querySelector('[data-sections]');
    const orderInput = document.querySelector('[name=order]');
    const sync = () => orderInput.value = [...list.children].map(li => li.dataset.key).join(',');
    list.addEventListener('click', (e) => {
        const li = e.target.closest('li');
        if (e.target.closest('[data-up]') && li.previousElementSibling) li.parentNode.insertBefore(li, li.previousElementSibling);
        if (e.target.closest('[data-down]') && li.nextElementSibling) li.parentNode.insertBefore(li.nextElementSibling, li);
        sync();
    });
    document.querySelectorAll('#theme-form input[type=color]').forEach(i => i.addEventListener('input', () => i.nextElementSibling.textContent = i.value));
</script>
@endpush
@endsection

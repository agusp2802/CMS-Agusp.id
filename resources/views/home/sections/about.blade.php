@php
    $s = $stats ?: ['articles' => 0];
    $aboutImage = $highlights->first()?->image_url;
    $storeOn = ($site->store_enabled ?? true);
@endphp
<section class="container-x grid items-center gap-14 lg:grid-cols-2">
    <div class="relative mx-auto w-full max-w-md">
        <div class="aspect-[4/4.4] overflow-hidden bg-gradient-to-br from-brand-500/80 via-accent to-brand-500 shadow-2xl shadow-brand-500/20" style="border-radius: 62% 38% 46% 54% / 48% 56% 44% 52%">
            @if($aboutImage)
                <img src="{{ $aboutImage }}" alt="" class="h-full w-full object-cover" loading="lazy">
            @else
                <div class="flex h-full flex-col justify-end gap-2 p-10 text-white">
                    @foreach($categories->take(3) as $cat)
                        <span class="w-fit rounded-full bg-white/20 px-4 py-1.5 text-sm font-bold backdrop-blur">#{{ $cat->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="absolute -right-3 top-8 grid h-32 w-32 place-items-center rounded-full bg-white text-center shadow-xl ring-8 ring-brand-500/10 sm:-right-8 dark:bg-slate-900">
            <span><span class="block font-serif text-4xl font-black text-brand-500">{{ $s['articles'] }}+</span><span class="block px-3 text-xs font-bold leading-tight text-[var(--ink)] dark:text-white">artikel diterbitkan</span></span>
        </div>
        <svg class="absolute -bottom-6 -right-4 hidden h-20 w-40 text-brand-500/60 sm:block" fill="none" viewBox="0 0 160 80"><path d="M4 60C40 10 100 4 150 40" stroke="currentColor" stroke-width="2.5" stroke-dasharray="7 7" stroke-linecap="round"/><path d="m138 28 12 12-16 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>

    <div>
        <span class="text-sm font-extrabold uppercase tracking-widest text-brand-500">Tentang kami</span>
        <h2 class="mt-3 font-serif text-3xl font-black leading-tight tracking-tight text-[var(--ink)] sm:text-4xl dark:text-white">{{ $theme->get('about_title') ?: 'Konten yang praktis, produk yang langsung bisa dipakai' }}</h2>
        <p class="mt-5 leading-relaxed text-slate-600 dark:text-slate-400">{{ $theme->get('about_text') ?: ($site->footer_about ?: $site->site_description ?: 'Kami menulis panduan yang mudah diikuti dan membuat produk digital untuk membantu pekerjaanmu lebih cepat.') }}</p>
        <div class="mt-8 grid gap-6 sm:grid-cols-2">
            <div class="flex gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-500/10 text-brand-500"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6.5A2.5 2.5 0 0 0 4 21.5"/><path d="M8 7h7M8 11h5"/></svg></span>
                <span><span class="block font-extrabold text-[var(--ink)] dark:text-white">Panduan praktis</span><span class="text-sm text-slate-500">Langkah jelas, bahasa sederhana, langsung bisa dicoba.</span></span>
            </div>
            <div class="flex gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-500/10 text-brand-500"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg></span>
                <span><span class="block font-extrabold text-[var(--ink)] dark:text-white">{{ $storeOn ? 'Produk digital' : 'Selalu diperbarui' }}</span><span class="text-sm text-slate-500">{{ $storeOn ? 'Template & aset siap pakai, unduh kapan saja.' : 'Topik baru rutin ditambahkan setiap pekan.' }}</span></span>
            </div>
        </div>
        <a href="{{ route('articles.index') }}" class="mt-9 inline-flex items-center gap-2 rounded-full bg-[var(--ink)] px-7 py-3.5 font-bold text-white transition hover:-translate-y-0.5 hover:shadow-xl dark:bg-white dark:text-slate-900">Jelajahi artikel <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
    </div>
</section>

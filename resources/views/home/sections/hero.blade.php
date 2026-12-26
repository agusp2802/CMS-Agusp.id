@php
    use App\Support\Theme;
    $s = $stats ?: ['articles' => 0, 'views' => 0, 'categories' => 0, 'products' => 0, 'comments' => 0];
    $heroImage = $theme->get('hero_image') ?: ($featured?->image_url);
    $topCats = $categories->sortByDesc('articles_count')->take(5)->values();
    $maxCount = max(1, (int) $topCats->max('articles_count'));
    $storeOn = ($site->store_enabled ?? true);
@endphp
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -left-32 top-10 h-72 w-72 rounded-full bg-brand-500/10 blur-3xl"></div>
    <div class="container-x grid items-center gap-14 py-6 lg:grid-cols-2 lg:py-10">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-4 py-1.5 text-sm font-bold text-brand-600 dark:text-brand-100">
                <span class="h-2 w-2 rounded-full bg-brand-500"></span>{{ $theme->get('hero_badge') ?: 'Blog & produk digital' }}
            </span>
            <h1 class="mt-6 font-serif text-4xl font-black leading-[1.1] tracking-tight text-[var(--ink)] sm:text-5xl lg:text-6xl dark:text-white">
                {{ $theme->get('hero_title') ?: ($site->site_tagline ?: 'Tumbuh bersama '.$site->site_name) }}
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                {{ $theme->get('hero_text') ?: ($site->site_description ?: 'Tulisan praktis seputar teknologi, gadget, keuangan, dan karier — plus produk digital yang siap kamu pakai.') }}
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-5">
                <a href="{{ $storeOn ? route('store.index') : route('articles.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-brand-500 to-accent px-7 py-3.5 font-bold text-white shadow-xl shadow-brand-500/30 transition hover:-translate-y-0.5 hover:shadow-2xl">
                    {{ $storeOn ? 'Lihat produk' : 'Mulai membaca' }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
                <a href="{{ $featured ? route('article.show', $featured->slug) : route('articles.index') }}" class="group inline-flex items-center gap-3 font-bold text-[var(--ink)] dark:text-white">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-white text-brand-500 shadow-lg shadow-brand-500/20 ring-8 ring-brand-500/10 transition group-hover:scale-110 dark:bg-slate-900">
                        <svg class="ml-0.5 h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l11-6.5a1 1 0 0 0 0-1.72l-11-6.5A1 1 0 0 0 8 5.5z"/></svg>
                    </span>
                    Baca artikel pilihan
                </a>
            </div>
        </div>

        <div class="relative mx-auto aspect-square w-full max-w-[30rem]">
            <div class="absolute inset-[6%] rounded-full bg-gradient-to-br from-accent to-brand-500 shadow-2xl shadow-brand-500/30"></div>
            <div class="absolute inset-[6%] rounded-full border-[14px] border-white/25"></div>
            <div class="absolute inset-[13%] overflow-hidden rounded-full">
                @if($heroImage)
                    <img src="{{ $heroImage }}" alt="" fetchpriority="high" class="h-full w-full object-cover">
                @else
                    {{-- Tanpa foto: tampilkan cuplikan artikel terbaru di dalam lingkaran. --}}
                    <div class="flex h-full w-full flex-col items-center justify-center gap-3 px-[12%] text-center">
                        <span class="font-serif text-7xl font-black tracking-tight text-white/95 drop-shadow sm:text-8xl">{{ mb_strtolower(mb_substr($site->site_name, 0, 2)) }}</span>
                        @foreach($highlights->take(2) as $h)
                            <a href="{{ route('article.show', $h->slug) }}" class="w-full truncate rounded-full bg-white/20 px-4 py-2 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/30">{{ $h->title }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="absolute -left-2 top-[14%] flex items-center gap-3 rounded-2xl bg-white p-3.5 pr-5 shadow-xl shadow-slate-900/10 sm:-left-8 dark:bg-slate-900">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-500/10 text-brand-500">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span><span class="block text-xs font-semibold text-slate-500">Total dibaca</span><span class="text-xl font-black text-[var(--ink)] dark:text-white">{{ Theme::compact($s['views']) }}</span></span>
            </div>

            @if($topCats->count())
                <div class="absolute -right-2 bottom-[8%] w-48 rounded-2xl bg-white p-4 shadow-xl shadow-slate-900/10 sm:-right-6 dark:bg-slate-900">
                    <p class="text-xs font-bold text-[var(--ink)] dark:text-white">Artikel per topik</p>
                    <div class="mt-3 flex h-20 items-end gap-2">
                        @foreach($topCats as $i => $c)
                            <span title="{{ $c->name }}: {{ $c->articles_count }}" class="flex-1 rounded-t-md {{ $i === 0 ? 'bg-brand-500' : 'bg-brand-500/25' }}" style="height: {{ max(12, round($c->articles_count / $maxCount * 100)) }}%"></span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="absolute right-[4%] top-[2%] rounded-full bg-[var(--ink)] px-4 py-2 text-sm font-bold text-white shadow-lg">{{ $s['articles'] }} artikel</div>
        </div>
    </div>
</section>

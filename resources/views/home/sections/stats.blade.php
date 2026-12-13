@php($s = $stats ?: ['articles' => 0, 'views' => 0, 'categories' => 0, 'products' => 0, 'comments' => 0])
@php($items = array_filter([
    [\App\Support\Theme::compact($s['views']).'+', 'Kali dibaca'],
    [$s['articles'].'+', 'Artikel'],
    ($site->store_enabled ?? true) && $s['products'] ? [$s['products'], 'Produk digital'] : [$s['categories'], 'Topik'],
]))
<section class="container-x">
    <div class="relative overflow-hidden rounded-[2.25rem] bg-[var(--ink)] px-8 py-14 text-white sm:px-14 lg:py-16">
        <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-60 w-60 rounded-full bg-accent/15 blur-3xl"></div>
        <div class="relative grid items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
            <div>
                <h2 class="font-serif text-3xl font-black leading-tight tracking-tight sm:text-4xl">Belajar dan berkembang bersama {{ $site->site_name }}</h2>
                <p class="mt-4 max-w-lg leading-relaxed text-white/70">Setiap angka di sini dihitung langsung dari situs: tulisan yang terbit, topik yang dibahas, dan berapa kali semuanya dibaca.</p>
            </div>
            <div class="grid grid-cols-3 gap-4 text-center">
                @foreach($items as [$value, $label])
                    <div class="rounded-2xl bg-white/5 px-2 py-6 ring-1 ring-white/10">
                        <p class="font-serif text-3xl font-black text-accent sm:text-4xl">{{ $value }}</p>
                        <p class="mt-1 text-xs font-semibold text-white/70 sm:text-sm">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

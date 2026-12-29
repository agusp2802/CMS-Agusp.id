{{-- Gambar sampul artikel; fallback gradasi warna kategori bila gambar tidak ada --}}
@php($accent = $article->category?->accent ?? '#4f46e5')
<div class="relative overflow-hidden {{ $class ?? 'aspect-[16/10]' }}" style="background: linear-gradient(135deg, {{ $accent }} 0%, {{ $accent }}cc 45%, #0f172a 130%)">
    @if($article->image_url)
        <img src="{{ $article->image_url }}" alt="{{ $article->image_alt ?: $article->title }}" {!! ($big ?? false) ? 'fetchpriority="high"' : 'loading="lazy"' !!} class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
    @else
        <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 20%, #fff 0 1px, transparent 2px); background-size: 22px 22px"></div>
        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/15 blur-2xl"></div>
        <div class="absolute inset-0 flex items-end p-5">
            <span class="font-serif text-5xl font-bold leading-none text-white/25 {{ $big ?? false ? 'sm:text-8xl' : '' }}">{{ \Illuminate\Support\Str::of($article->category?->name ?? 'agusp')->substr(0, 1) }}</span>
        </div>
    @endif
</div>

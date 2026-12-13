<article class="card card-hover group relative flex flex-col">
    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-brand-500 to-accent">
        @if($product->cover_url)
            <img src="{{ $product->cover_url }}" alt="{{ $product->name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <div class="absolute inset-0 opacity-25" style="background-image: radial-gradient(circle at 20% 20%, #fff 0 1px, transparent 2px); background-size: 20px 20px"></div>
            <div class="absolute inset-0 grid place-items-center p-6 text-center"><span class="font-serif text-2xl font-semibold leading-tight text-white/90">{{ $product->name }}</span></div>
        @endif
        <div class="absolute left-3 top-3 flex gap-1.5">
            <span class="pill bg-white/90 text-slate-800 backdrop-blur">{{ $product->type_label }}</span>
            @if($product->discount_percent)<span class="pill bg-rose-500 text-white">-{{ $product->discount_percent }}%</span>@endif
        </div>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg font-bold leading-snug text-slate-900 group-hover:text-brand-600 dark:text-white">
            <a href="{{ route('store.show', $product) }}" class="after:absolute after:inset-0">{{ $product->name }}</a>
        </h3>
        @if($product->tagline)<p class="mt-1.5 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">{{ $product->tagline }}</p>@endif
        <div class="mt-auto flex items-end justify-between gap-3 pt-5">
            <div>
                @if($product->discount_percent)<p class="text-xs text-slate-400 line-through">{{ \App\Models\Product::rupiah($product->price) }}</p>@endif
                <p class="text-xl font-extrabold tracking-tight {{ $product->is_free ? 'text-emerald-600' : 'text-slate-900 dark:text-white' }}">{{ \App\Models\Product::rupiah($product->final_price) }}</p>
            </div>
            <span class="btn-primary relative z-10 px-4 py-2 text-xs">{{ $product->is_free ? 'Ambil' : 'Beli' }} →</span>
        </div>
    </div>
</article>

@if(($site->store_enabled ?? true) && $products->count())
    <section class="{{ $theme->get('layout') === 'store' ? 'bg-gradient-to-b from-brand-50 to-transparent py-14 dark:from-brand-500/5' : '' }}">
        <div class="container-x">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Toko</p>
                    <h2 class="mt-1 font-serif text-3xl font-semibold text-slate-900 sm:text-4xl dark:text-white">Produk Digital</h2>
                    <p class="mt-2 max-w-xl text-slate-600 dark:text-slate-400">Template, source code, dan e-book siap pakai untuk mempercepat pekerjaan kamu.</p>
                </div>
                <a href="{{ route('store.index') }}" class="group text-sm font-semibold text-brand-600">Lihat semua produk <span class="inline-block transition group-hover:translate-x-1">→</span></a>
            </div>
            <div class="grid gap-6 sm:grid-cols-2 {{ [1 => 'lg:grid-cols-2', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][$products->count()] ?? 'lg:grid-cols-4' }}">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>
@endif

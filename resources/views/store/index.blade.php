@extends('layouts.app', ['title' => 'Produk Digital', 'description' => 'Template, source code, e-book, dan produk digital siap pakai dari '.$site->site_name.'. Bayar aman, lalu unduh langsung dari akunmu.', 'noindex' => $products->total() === 0])

@section('content')
    <section class="border-b border-slate-200 bg-gradient-to-b from-brand-50 to-transparent dark:border-slate-800 dark:from-brand-500/5">
        <div class="container-x py-12 sm:py-16">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Toko</p>
            <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">Produk Digital</h1>
            <p class="mt-3 max-w-2xl text-slate-600 dark:text-slate-400">Dibuat dan dipakai sendiri, lalu dirapikan supaya kamu bisa langsung pakai. Pembayaran aman, file dikirim lewat tautan unduhan pribadi.</p>
            @if($types->count() > 1)
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('store.index') }}" class="pill {{ ! $activeType ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-800' }}">Semua</a>
                    @foreach($types as $type => $count)
                        <a href="{{ route('store.index', ['jenis' => $type]) }}" class="pill {{ $activeType === $type ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-800' }}">{{ \App\Models\Product::TYPES[$type] ?? $type }} <span class="opacity-60">{{ $count }}</span></a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="container-x mt-12">
        @if($products->count())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="mt-12">{{ $products->links() }}</div>
        @else
            <div class="card mx-auto max-w-lg p-12 text-center">
                <div class="text-5xl">🛍️</div>
                <h2 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">Produk segera hadir</h2>
                <p class="mt-2 text-sm text-slate-500">Sedang disiapkan. Sementara itu, baca dulu artikel terbaru.</p>
                <a href="{{ route('articles.index') }}" class="btn-primary mt-6">Baca artikel</a>
            </div>
        @endif
    </section>
@endsection

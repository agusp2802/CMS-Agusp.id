@extends('layouts.app', ['title' => $product->meta_title ?: $product->name, 'description' => $product->meta_description ?: ($product->tagline ?: \App\Support\Seo::excerpt($product->description)), 'ogImage' => $product->cover_url ? url($product->cover_url) : null])
@push('meta'){!! \App\Support\Seo::product($product) !!}@endpush

@section('content')
    <div class="container-x pt-8">
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-brand-600">Beranda</a><span>/</span>
            <a href="{{ route('store.index') }}" class="hover:text-brand-600">Produk</a><span>/</span>
            <span class="truncate text-slate-700 dark:text-slate-300">{{ $product->name }}</span>
        </nav>
    </div>

    <section class="container-x mt-6 grid gap-10 lg:grid-cols-[1fr_400px]">
        <div class="min-w-0">
            <div class="card relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-brand-500 to-accent">
                @if($product->cover_url)
                    <img src="{{ $product->cover_url }}" alt="{{ $product->name }}" class="absolute inset-0 h-full w-full object-cover">
                @else
                    <div class="absolute inset-0 opacity-25" style="background-image: radial-gradient(circle at 20% 20%, #fff 0 1px, transparent 2px); background-size: 22px 22px"></div>
                    <div class="absolute inset-0 grid place-items-center p-10 text-center"><span class="font-serif text-4xl font-semibold text-white">{{ $product->name }}</span></div>
                @endif
            </div>

            @if($product->features)
                <div class="card mt-8 p-6">
                    <h2 class="font-bold text-slate-900 dark:text-white">Yang kamu dapatkan</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach($product->features as $feature)
                            <li class="flex gap-3 text-sm text-slate-700 dark:text-slate-300"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">✓</span>{{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($product->description)
                <div class="prose-blog mt-10 max-w-none">{!! \App\Support\Html::clean($product->description) !!}</div>
            @endif
        </div>

        <aside>
            <div class="card space-y-5 p-6 lg:sticky lg:top-24" id="beli">
                <div class="flex flex-wrap gap-2">
                    <span class="pill bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-100">{{ $product->type_label }}</span>
                    @if($product->version)<span class="pill bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">v{{ $product->version }}</span>@endif
                    @if($product->sales_count)<span class="pill bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $product->sales_count }} terjual</span>@endif
                </div>
                <div>
                    <h1 class="font-serif text-2xl font-semibold leading-tight text-slate-900 sm:text-3xl dark:text-white">{{ $product->name }}</h1>
                    @if($product->tagline)<p class="mt-2 text-slate-600 dark:text-slate-400">{{ $product->tagline }}</p>@endif
                </div>
                <div class="flex items-end gap-3">
                    <p class="text-3xl font-extrabold tracking-tight {{ $product->is_free ? 'text-emerald-600' : 'text-slate-900 dark:text-white' }}">{{ \App\Models\Product::rupiah($product->final_price) }}</p>
                    @if($product->discount_percent)
                        <p class="pb-1 text-sm text-slate-400 line-through">{{ \App\Models\Product::rupiah($product->price) }}</p>
                        <span class="pill mb-1 bg-rose-500 text-white">Hemat {{ $product->discount_percent }}%</span>
                    @endif
                </div>

                @php($buyer = auth('customer')->user())
                @php($methods = \App\Http\Controllers\StoreController::methods())
                @if(! $buyer)
                    <div class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                        <a href="{{ route('customer.login', ['kembali' => '/'.request()->path().'#beli']) }}" class="btn-primary w-full py-3 text-base">Masuk untuk {{ $product->is_free ? 'mengambil' : 'membeli' }}</a>
                        <a href="{{ route('customer.register', ['kembali' => '/'.request()->path().'#beli']) }}" class="btn w-full border border-slate-200 dark:border-slate-700">Belum punya akun? Daftar</a>
                        <p class="text-center text-xs text-slate-500">Pembelian tersimpan di akunmu, jadi produk bisa diunduh ulang kapan saja.</p>
                    </div>
                @elseif(! $product->is_free && ! $methods)
                    <p class="border-t border-slate-200 pt-5 text-sm text-slate-500 dark:border-slate-800">Pembayaran belum dibuka. Silakan hubungi penjual.</p>
                @else
                    <form method="POST" action="{{ route('store.checkout', $product) }}" class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                        @csrf
                        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm dark:bg-slate-800/60">
                            <p class="text-xs text-slate-500">Dibeli sebagai</p>
                            <p class="font-semibold text-slate-900 dark:text-white">{{ $buyer->name }} <span class="font-normal text-slate-500">· {{ $buyer->email }}</span></p>
                        </div>
                        @unless($product->is_free)
                            <input name="buyer_phone" value="{{ old('buyer_phone', $buyer->phone) }}" placeholder="No. WhatsApp (opsional)" class="input">
                            @error('buyer_phone')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                            <fieldset class="space-y-2">
                                <legend class="mb-2 text-sm font-semibold">Metode pembayaran</legend>
                                @foreach($methods as $key => $label)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:border-slate-700 dark:has-[:checked]:bg-brand-500/10">
                                        <input type="radio" name="payment_method" value="{{ $key }}" @checked(old('payment_method', array_key_first($methods)) === $key)>
                                        <span><span class="block font-semibold">{{ $key === 'midtrans' ? 'Bayar online otomatis' : 'Transfer manual' }}</span><span class="text-xs text-slate-500">{{ $key === 'midtrans' ? 'VA bank, QRIS, GoPay/ShopeePay, kartu. Lunas otomatis.' : 'Transfer lalu unggah bukti, dicek admin.' }}</span></span>
                                    </label>
                                @endforeach
                                @error('payment_method')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                            </fieldset>
                        @endunless
                        <button class="btn-primary w-full py-3 text-base">{{ $product->is_free ? 'Dapatkan gratis' : 'Beli sekarang' }}</button>
                        <p class="text-center text-xs text-slate-500">{{ $product->is_free ? 'Tautan unduhan langsung muncul setelah ini.' : 'Setelah lunas, produk muncul di “Akun saya”.' }}</p>
                    </form>
                @endif

                @if($product->demo_url)
                    <a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="btn w-full border border-slate-200 dark:border-slate-700">Lihat demo ↗</a>
                @endif
                <ul class="space-y-2 border-t border-slate-200 pt-5 text-xs text-slate-500 dark:border-slate-800">
                    <li>🔒 Tautan unduhan pribadi, hanya untuk pembeli</li>
                    <li>⚡ Akses instan setelah pembayaran diverifikasi</li>
                    <li>💬 Bantuan lewat email{{ $site->whatsapp_number ? ' & WhatsApp' : '' }}</li>
                </ul>
            </div>
        </aside>
    </section>

    @if($others->count())
        <section class="container-x mt-20">
            <h2 class="font-serif text-3xl font-semibold text-slate-900 dark:text-white">Produk lainnya</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($others as $p)@include('partials.product-card', ['product' => $p])@endforeach
            </div>
        </section>
    @endif
@endsection

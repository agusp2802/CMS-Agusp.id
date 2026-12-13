@extends('admin.layout', ['title' => 'Dashboard'])

@section('content')
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-600 via-violet-600 to-fuchsia-600 p-6 text-white shadow-xl shadow-brand-600/20 sm:p-8">
        <div class="absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/10"></div>
        <p class="text-sm text-white/80">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h2 class="mt-1 font-serif text-2xl font-semibold sm:text-3xl">Halo, {{ explode(' ', auth()->user()->name)[0] }} 👋</h2>
        <p class="mt-2 max-w-lg text-sm text-white/80">Siap menulis sesuatu hari ini?</p>
        <a href="{{ route('admin.articles.create') }}" class="btn mt-5 bg-white text-brand-700 hover:bg-brand-50">+ Tulis artikel baru</a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach([
            ['Pendapatan bulan ini', 'Rp'.number_format($stats['revenueMonth'], 0, ',', '.'), 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10', route('admin.orders.index', ['status' => 'paid'])],
            ['Pesanan perlu diproses', $stats['ordersToReview'], 'text-amber-600 bg-amber-50 dark:bg-amber-500/10', route('admin.orders.index', ['status' => 'awaiting_review'])],
            ['Artikel terbit', $stats['published'], 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10', route('admin.articles.index', ['status' => 'published'])],
            ['Draf', $stats['drafts'], 'text-amber-600 bg-amber-50 dark:bg-amber-500/10', route('admin.articles.index', ['status' => 'draft'])],
            ['Total pembaca', number_format($stats['views'], 0, ',', '.'), 'text-brand-600 bg-brand-50 dark:bg-brand-500/10', route('admin.articles.index')],
            ['Komentar menunggu', $stats['pending'], 'text-rose-600 bg-rose-50 dark:bg-rose-500/10', route('admin.comments.index')],
        ] as [$label, $value, $cls, $href])
            <a href="{{ $href }}" class="card card-hover p-5">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $value }}</p>
                <span class="pill mt-3 {{ $cls }}">Lihat →</span>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="font-bold">Terakhir diperbarui</h3>
                <a href="{{ route('admin.articles.index') }}" class="text-sm font-semibold text-brand-600">Semua artikel →</a>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($recent as $a)
                    <li class="flex items-center gap-4 px-5 py-3">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $a->category?->accent }}"></span>
                        <a href="{{ route('admin.articles.edit', $a) }}" class="min-w-0 flex-1 truncate text-sm font-medium hover:text-brand-600">{{ $a->title }}</a>
                        @include('admin.partials.status', ['status' => $a->status])
                        <span class="hidden w-28 text-right text-xs text-slate-500 sm:block">{{ $a->updated_at?->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h3 class="font-bold">🔥 Terpopuler</h3></div>
            <ol class="space-y-3 p-5">
                @foreach($popular as $i => $a)
                    @php($max = max(1, $popular->first()->views))
                    <li>
                        <div class="flex justify-between gap-3 text-sm"><a href="{{ route('admin.articles.edit', $a) }}" class="truncate font-medium hover:text-brand-600">{{ $a->title }}</a><span class="shrink-0 text-slate-500">{{ number_format($a->views, 0, ',', '.') }}</span></div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-fuchsia-500" style="width: {{ round($a->views / $max * 100) }}%"></div></div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="font-bold">Pesanan terbaru</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-600">Semua pesanan →</a>
            </div>
            @forelse($recentOrders as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center gap-4 border-b border-slate-100 px-5 py-3 last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/40">
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $o->buyer_name }} · {{ $o->product?->name }}</p><p class="text-xs text-slate-500">{{ $o->code }} · {{ $o->created_at->diffForHumans() }}</p></div>
                    <span class="text-sm font-semibold">{{ \App\Models\Product::rupiah($o->amount) }}</span>
                    @include('admin.partials.order-status', ['status' => $o->status])
                </a>
            @empty
                <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada pesanan. <a href="{{ route('admin.products.create') }}" class="font-semibold text-brand-600">Tambah produk pertama →</a></div>
            @endforelse
        </div>
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h3 class="font-bold">Akses cepat</h3></div>
            <div class="grid grid-cols-2 gap-3 p-5 text-sm">
                <a href="{{ route('admin.articles.create') }}" class="rounded-xl border border-slate-200 p-3 font-medium hover:border-brand-500 dark:border-slate-700">✍️ Tulis artikel</a>
                <a href="{{ route('admin.products.create') }}" class="rounded-xl border border-slate-200 p-3 font-medium hover:border-brand-500 dark:border-slate-700">📦 Produk baru</a>
                <a href="{{ route('admin.themes.index') }}" class="rounded-xl border border-slate-200 p-3 font-medium hover:border-brand-500 dark:border-slate-700">🎨 Ganti tema</a>
                <a href="{{ route('admin.settings') }}#toko" class="rounded-xl border border-slate-200 p-3 font-medium hover:border-brand-500 dark:border-slate-700">💳 Pembayaran</a>
            </div>
        </div>

        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="font-bold">Komentar menunggu moderasi</h3>
                <a href="{{ route('admin.comments.index') }}" class="text-sm font-semibold text-brand-600">Moderasi →</a>
            </div>
            @forelse($pendingComments as $c)
                <div class="border-b border-slate-100 px-5 py-3 last:border-0 dark:border-slate-800">
                    <p class="text-sm"><b>{{ $c->name }}</b> <span class="text-slate-500">di</span> {{ \Illuminate\Support\Str::limit($c->article?->title, 50) }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $c->body }}</p>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada komentar yang menunggu. 🎉</p>
            @endforelse
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h3 class="font-bold">Aktivitas terbaru</h3></div>
            <ul class="space-y-3 p-5">
                @forelse($activity as $log)
                    <li class="flex gap-3 text-sm">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>
                        <div><p class="text-slate-700 dark:text-slate-300">{{ $log->description }}</p><p class="text-xs text-slate-500">{{ $log->user_name ?? 'Sistem' }} · {{ \Illuminate\Support\Carbon::parse($log->created_at)->diffForHumans() }}</p></div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection

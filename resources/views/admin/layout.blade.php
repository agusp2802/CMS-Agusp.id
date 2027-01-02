<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} · Admin agusp.id</title>
    <link rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Branding::icon(192) }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|fraunces:600&display=swap" rel="stylesheet">
    <script>if (localStorage.theme === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');</script>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
@php
    $pending = \App\Models\Comment::where('is_approved', false)->count();
    $pendingOrders = \App\Models\Order::whereIn('status', ['pending', 'awaiting_review'])->count();
    $nav = [
        ['admin.dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10', 'admin.dashboard'],
        ['admin.articles.index', 'Artikel', 'M4 5h16M4 10h16M4 15h10M4 20h7', 'admin.articles.*'],
        ['admin.products.index', 'Produk', 'M20 7 12 3 4 7v10l8 4 8-4zM4 7l8 4 8-4M12 11v10', 'admin.products.*'],
        ['admin.orders.index', 'Pesanan', 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0', 'admin.orders.*'],
        ['admin.customers.index', 'Pelanggan', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8', 'admin.customers.*'],
        ['admin.pages.index', 'Halaman', 'M7 3h7l5 5v13H7zM14 3v5h5', 'admin.pages.*'],
        ['admin.categories.index', 'Kategori', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z', 'admin.categories.*'],
        ['admin.tags.index', 'Tag', 'M3 12V3h9l9 9-9 9zM7.5 7.5h.01', 'admin.tags.*'],
        ['admin.comments.index', 'Komentar', 'M21 12a8 8 0 0 1-12 7l-6 2 2-5a8 8 0 1 1 16-4z', 'admin.comments.*'],
        ['admin.themes.index', 'Tema', 'M12 22a10 10 0 1 1 10-10c0 2.5-2 3-3.5 3H16a2 2 0 0 0-1.5 3.3A2 2 0 0 1 12 22zM7.5 10.5h.01M10.5 7h.01M15 7.5h.01', 'admin.themes.*'],
        ['admin.gamehub.index', 'Gamehub', 'M7 8h10a5 5 0 0 1 0 10c-2 0-2.500-2-5-2s-3 2-5 2A5 5 0 0 1 7 8zM8 11v4M6 13h4M15.5 12h.01M17.500 14h.01', 'admin.gamehub.*'],
        ['admin.ads', 'Iklan', 'M3 10v4h4l8 5V5l-8 5zM18.5 9a4 4 0 0 1 0 6M8 14l1.5 6H12', 'admin.ads'],
        ['admin.settings', 'Pengaturan', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1A1.7 1.7 0 0 0 7 19.4l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 13.7H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 7l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10.3 3V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z', 'admin.settings'],
    ];
    if (auth()->user()->role !== 'admin') {
        $nav = array_filter($nav, fn ($n) => ! in_array($n[0], ['admin.ads', 'admin.gamehub.index'], true));
    }
@endphp
<div class="flex min-h-screen">
    <aside data-sidebar class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex dark:border-slate-800 dark:bg-slate-900">
        <a href="{{ route('admin.dashboard') }}" class="flex h-16 items-center gap-2.5 border-b border-slate-200 px-6 dark:border-slate-800">
            <img src="{{ \App\Support\Branding::icon(192) }}" alt="" class="h-9 w-9 rounded-xl">
            <span><span class="block text-sm font-extrabold text-slate-900 dark:text-white">agusp.id</span><span class="block text-[11px] text-slate-500">Panel Admin</span></span>
        </a>
        <nav class="flex-1 space-y-1 overflow-y-auto p-4">
            <a href="{{ route('admin.articles.create') }}" class="btn-primary mb-4 w-full">+ Tulis Artikel</a>
            @foreach($nav as [$route, $label, $icon, $pattern])
                @php($active = request()->routeIs($pattern))
                <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-100' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    <span class="flex-1">{{ $label }}</span>
                    @if($label === 'Komentar' && $pending)<span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pending }}</span>@endif
                    @if($label === 'Pesanan' && $pendingOrders)<span class="rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingOrders }}</span>@endif
                </a>
            @endforeach
        </nav>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">↗ Lihat situs</a>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/80 px-4 backdrop-blur-xl sm:px-8 dark:border-slate-800 dark:bg-slate-950/80">
            <div class="flex items-center gap-3">
                <button onclick="document.querySelector('[data-sidebar]').classList.toggle('hidden');document.querySelector('[data-sidebar]').classList.toggle('flex')" class="grid h-9 w-9 place-items-center rounded-xl hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800" aria-label="Menu">☰</button>
                <h1 class="text-lg font-bold text-slate-900 dark:text-white">{{ $title ?? 'Dashboard' }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <button data-theme-toggle class="grid h-9 w-9 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Ganti tema">◐</button>
                <a href="{{ route('admin.profile') }}" class="flex items-center gap-2 rounded-xl px-2 py-1.5 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-fuchsia-500 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden text-sm font-semibold sm:block">{{ auth()->user()->name }}</span>
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="rounded-xl px-3 py-2 text-sm text-slate-500 hover:bg-slate-100 hover:text-rose-600 dark:hover:bg-slate-800">Keluar</button></form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-8">
            @foreach(['success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300', 'error' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300'] as $key => $cls)
                @if(session($key))<div class="mb-6 rounded-xl border px-4 py-3 text-sm font-medium {{ $cls }}">{{ session($key) }}</div>@endif
            @endforeach
            @if($errors->any())
                <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300">
                    <p class="font-semibold">Periksa lagi isian berikut:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>

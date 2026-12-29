<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($siteName = $site->site_name ?: config('app.name'))
    @php($pageNo = (int) request()->query('page') > 1 ? ' – Halaman '.(int) request()->query('page') : '')
    @php($shareTitle = isset($title) ? ($seoTitle ?? $title).$pageNo : ($site->seo_home_title ?: $siteName.' — '.$site->site_tagline))
    @php($metaTitle = isset($title) ? \App\Support\Seo::title($shareTitle, $siteName) : $shareTitle)
    @php($metaDescription = ($description ?? null) ?: ($site->seo_home_description ?: $site->site_description))
    @php($canonicalUrl = ($canonical ?? null) ?: \App\Support\Seo::canonical())
    @php($shareImage = ($ogImage ?? null) ?: \App\Support\Seo::defaultImage($site))
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ ! $site->seo_indexing_enabled || ($noindex ?? false) ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }}" href="{{ route('feed') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    @if($site->seo_google_site_verification)<meta name="google-site-verification" content="{{ $site->seo_google_site_verification }}">@endif

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ ($ogTitle ?? null) ?: $shareTitle }}">
    <meta property="og:description" content="{{ ($ogDescription ?? null) ?: $metaDescription }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta name="twitter:card" content="summary_large_image">
    @if($site->adsense_client)<meta name="google-adsense-account" content="{{ $site->adsense_client }}">@endif

    @if(\App\Support\Adsense::allowed($site, (bool) ($noindex ?? false)))
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $site->adsense_client }}" crossorigin="anonymous"></script>
        <style>.iklan{margin:2.5rem 0;min-height:100px;clear:both}.iklan-label{display:block;margin-bottom:.5rem;text-align:center;font-size:.6875rem;letter-spacing:.08em;color:#94a3b8}.iklan:has(ins[data-ad-status="unfilled"]){display:none}</style>
    @endif
    @stack('meta')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="{{ $theme->fontsUrl() }}" rel="stylesheet">
    <script>
        (function () {
            var mode = @json($theme->get('mode', 'auto')), saved = localStorage.getItem('theme');
            var dark = saved ? saved === 'dark' : (mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches));
            if (dark) document.documentElement.classList.add('dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $theme->cssVariables() !!}</style>
    @if($themeCss = $theme->stylesheetUrl())<link rel="stylesheet" href="{{ $themeCss }}">@endif
</head>
<body class="flex min-h-screen flex-col font-sans" data-theme="{{ $theme->key }}">
    @php($link = fn ($u) => \Illuminate\Support\Str::startsWith($u, '/') ? url($u) : $u)

    @if($theme->get('announcement'))
        <div class="bg-gradient-to-r from-brand-600 to-accent text-center text-sm font-medium text-white">
            <div class="container-x py-2">
                @if($theme->get('announcement_url'))
                    <a href="{{ $link($theme->get('announcement_url')) }}" class="hover:underline">{{ $theme->get('announcement') }} <span aria-hidden="true">→</span></a>
                @else
                    {{ $theme->get('announcement') }}
                @endif
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl dark:border-slate-800/70 dark:bg-slate-950/80">
        <div class="container-x flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="group flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent text-sm font-extrabold text-white shadow-lg shadow-brand-500/30 transition group-hover:rotate-6">{{ mb_strtolower(mb_substr($siteName, 0, 2)) }}</span>
                <span class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $siteName }}</span>
            </a>

            <nav class="hidden items-center md:flex">
                @php($navItems = $headerMenu->map(fn ($i) => ['label' => $i->label, 'url' => $link($i->url), 'target' => $i->target]))
                @if(($site->store_enabled ?? true) && ! $headerMenu->contains(fn ($i) => str_starts_with($i->url, '/produk')))
                    @php($navItems->push(['label' => 'Produk', 'url' => route('store.index'), 'target' => '_self']))
                @endif
                @foreach($navItems as $item)
                    @php($item = (object) $item)
                    @php($active = url()->current() === rtrim($item->url, '/') || url()->current() === $item->url || ($item->url === route('store.index') && request()->routeIs('store.*')))
                    <a href="{{ $item->url }}" target="{{ $item->target }}"
                       class="whitespace-nowrap rounded-lg px-2 py-2 text-sm font-medium transition lg:px-2.5 {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-100' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white' }}">{{ $item->label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <form action="{{ route('search') }}" class="relative hidden lg:block">
                    <input name="q" aria-label="Cari artikel" value="{{ $query ?? '' }}" placeholder="Cari {{ strtolower($site->search_placeholder ?: 'artikel') }}…" class="w-40 rounded-xl border border-slate-200 bg-slate-100/70 py-2 pl-9 pr-3 text-sm outline-none transition focus:border-brand-500 focus:bg-white dark:border-slate-800 dark:bg-slate-900">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </form>
                @if($site->store_enabled ?? true)
                    @php($buyer = auth('customer')->user())
                    <a href="{{ $buyer ? route('customer.account') : route('customer.login') }}" class="hidden items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 sm:inline-flex dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white" title="{{ $buyer ? 'Akun saya' : 'Masuk / daftar' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                        <span class="hidden lg:inline">{{ $buyer ? \Illuminate\Support\Str::before($buyer->name, ' ') : 'Masuk' }}</span>
                    </a>
                @endif
                @if($theme->get('layout') === 'business' && ($site->store_enabled ?? true))
                    <a href="{{ route('store.index') }}" class="hidden whitespace-nowrap rounded-full bg-gradient-to-r from-brand-500 to-accent px-5 py-2 text-sm font-bold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 xl:inline-flex">Mulai belanja</a>
                @endif
                <button data-theme-toggle class="grid h-9 w-9 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800" aria-label="Ganti tema">
                    <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                <button data-menu-toggle class="grid h-9 w-9 place-items-center rounded-xl text-slate-600 hover:bg-slate-100 md:hidden dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>
        <div data-mobile-menu class="hidden border-t border-slate-200 md:hidden dark:border-slate-800">
            <div class="container-x space-y-1 py-3">
                <form action="{{ route('search') }}" class="mb-2"><input name="q" aria-label="Cari artikel" placeholder="Cari artikel…" class="input"></form>
                @foreach($navItems as $item)
                    @php($item = (object) $item)
                    <a href="{{ $item->url }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">{{ $item->label }}</a>
                @endforeach
                @if($site->store_enabled ?? true)
                    <a href="{{ auth('customer')->check() ? route('customer.account') : route('customer.login') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800">{{ auth('customer')->check() ? 'Akun saya' : 'Masuk / Daftar' }}</a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900/50">
        <div class="container-x grid gap-10 py-14 md:grid-cols-12">
            <div class="md:col-span-5">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent text-sm font-extrabold text-white">{{ mb_strtolower(mb_substr($siteName, 0, 2)) }}</span>
                    <span class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $siteName }}</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $site->footer_about ?: $site->site_description }}</p>
                @if($site->contact_email)
                    <a href="mailto:{{ $site->contact_email }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-500">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>{{ $site->contact_email }}
                    </a>
                @endif
            </div>
            <div class="md:col-span-3">
                <h3 class="text-xs font-bold uppercase tracking-widest text-slate-400">Kategori</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach($navCategories as $cat)
                        <li><a href="{{ route('category.show', $cat) }}" class="flex items-center gap-2 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"><span class="h-2 w-2 rounded-full" style="background: {{ $cat->accent }}"></span>{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="md:col-span-4">
                <h3 class="text-xs font-bold uppercase tracking-widest text-slate-400">Tautan</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach($footerMenu as $item)
                        <li><a href="{{ $link($item->url) }}" target="{{ $item->target }}" class="text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">{{ $item->label }}</a></li>
                    @endforeach
                </ul>
                <div class="mt-6 flex gap-2">
                    @foreach(['social_instagram' => 'Instagram', 'social_x' => 'X', 'social_github' => 'GitHub', 'social_linkedin' => 'LinkedIn'] as $key => $label)
                        @if($site->$key)<a href="{{ $site->$key }}" target="_blank" rel="noopener" class="pill bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">{{ $label }}</a>@endif
                    @endforeach
                </div>
            </div>
        </div>
        <div class="border-t border-slate-200 dark:border-slate-800">
            <div class="container-x flex flex-col items-center justify-between gap-2 py-6 text-xs text-slate-500 sm:flex-row">
                <p>© {{ date('Y') }} {{ $siteName }}. {{ $site->footer_copyright }}</p>
                <p>Dibuat dengan Laravel & Tailwind CSS</p>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>

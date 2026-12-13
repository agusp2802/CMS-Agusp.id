<section class="container-x {{ $theme->get('layout') === 'minimal' ? 'max-w-4xl' : '' }}">
    <div class="mb-8 flex items-end justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Blog</p>
            <h2 class="mt-1 font-serif text-3xl font-semibold text-slate-900 sm:text-4xl dark:text-white">Artikel Terbaru</h2>
        </div>
        <a href="{{ route('articles.index') }}" class="group text-sm font-semibold text-brand-600">Semua artikel <span class="inline-block transition group-hover:translate-x-1">→</span></a>
    </div>

    @if($theme->get('layout') === 'minimal')
        <div class="divide-y divide-slate-200 dark:divide-slate-800">
            @foreach($latest as $article)
                <a href="{{ route('article.show', $article->slug) }}" class="group grid gap-2 py-6 sm:grid-cols-[140px_1fr] sm:gap-8">
                    <time class="text-sm text-slate-500">{{ $article->published_at->translatedFormat('d M Y') }}</time>
                    <div>
                        <h3 class="font-serif text-xl font-semibold text-slate-900 group-hover:text-brand-600 dark:text-white">{{ $article->title }}</h3>
                        <p class="mt-1.5 line-clamp-2 text-slate-600 dark:text-slate-400">{{ $article->summary }}</p>
                        <p class="mt-2 text-xs font-semibold" style="color: {{ $article->category?->accent }}">{{ $article->category?->name }} · {{ $article->reading_time }} menit</p>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="grid gap-10 {{ $theme->get('show_popular') ? 'lg:grid-cols-3' : '' }}">
            <div class="grid gap-6 sm:grid-cols-2 {{ $theme->get('show_popular') ? 'lg:col-span-2' : 'lg:grid-cols-3' }}">
                @foreach($latest as $article)
                    @include('partials.card', ['article' => $article])
                @endforeach
            </div>
            @if($theme->get('show_popular'))
                <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-6">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-slate-900 dark:text-white">Paling banyak dibaca</h3>
                        <ol class="mt-5 space-y-5">
                            @foreach($popular as $i => $article)
                                <li class="group flex gap-4">
                                    <span class="font-serif text-3xl font-bold leading-none text-slate-200 transition group-hover:text-brand-500 dark:text-slate-700">{{ sprintf('%02d', $i + 1) }}</span>
                                    <div>
                                        <a href="{{ route('article.show', $article->slug) }}" class="line-clamp-2 text-sm font-semibold leading-snug text-slate-800 hover:text-brand-600 dark:text-slate-200">{{ $article->title }}</a>
                                        <p class="mt-1 text-xs text-slate-500">{{ number_format($article->views, 0, ',', '.') }} pembaca</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    @if($ad && $ad->embed_code)<div class="overflow-hidden rounded-2xl">{!! $ad->embed_code !!}</div>@endif
                </aside>
            @endif
        </div>
    @endif
</section>

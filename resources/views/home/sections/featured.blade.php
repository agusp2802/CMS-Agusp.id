@if($featured)
    @if($theme->get('layout') === 'minimal')
        <section class="container-x max-w-4xl">
            <a href="{{ route('article.show', $featured->slug) }}" class="group block border-b border-slate-200 pb-10 dark:border-slate-800">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Terbaru · {{ $featured->category?->name }}</p>
                <h2 class="mt-3 font-serif text-4xl font-semibold leading-tight tracking-tight text-slate-900 group-hover:text-brand-600 sm:text-5xl dark:text-white">{{ $featured->title }}</h2>
                <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600 dark:text-slate-400">{{ $featured->summary }}</p>
                <div class="mt-5">@include('partials.meta', ['article' => $featured])</div>
            </a>
        </section>
    @else
        <section class="container-x">
            <div class="grid gap-6 lg:grid-cols-5">
                <article class="card card-hover group relative lg:col-span-3">
                    @include('partials.cover', ['article' => $featured, 'class' => 'aspect-[16/9] lg:aspect-auto lg:h-full lg:min-h-[440px]', 'big' => true])
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-6 sm:p-8">
                        <span class="pill bg-white/15 text-white backdrop-blur">Terbaru · {{ $featured->category?->name }}</span>
                        <h2 class="mt-3 font-serif text-2xl font-semibold leading-tight text-white sm:text-4xl">
                            <a href="{{ route('article.show', $featured->slug) }}" class="after:absolute after:inset-0">{{ $featured->title }}</a>
                        </h2>
                        <p class="mt-3 line-clamp-2 max-w-2xl text-sm text-slate-200 sm:text-base">{{ $featured->summary }}</p>
                        <p class="mt-4 text-xs text-slate-300">{{ $featured->published_at->translatedFormat('d F Y') }} · {{ $featured->reading_time }} menit baca</p>
                    </div>
                </article>
                <div class="grid gap-6 lg:col-span-2">
                    @foreach($highlights as $article)
                        <article class="card card-hover group relative grid grid-cols-5">
                            @include('partials.cover', ['article' => $article, 'class' => 'col-span-2 h-full min-h-[170px]'])
                            <div class="col-span-3 flex flex-col p-5">
                                @include('partials.category-pill', ['category' => $article->category])
                                <h3 class="mt-3 line-clamp-3 font-bold leading-snug text-slate-900 group-hover:text-brand-600 dark:text-white">
                                    <a href="{{ route('article.show', $article->slug) }}" class="after:absolute after:inset-0">{{ $article->title }}</a>
                                </h3>
                                <div class="mt-auto pt-3">@include('partials.meta', ['article' => $article])</div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endif

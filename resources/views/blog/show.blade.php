@extends('layouts.app', [
    'title' => $article->meta_title ?: $article->title,
    'description' => $article->meta_description ?: $article->summary,
    'canonical' => $article->canonical_url,
    'noindex' => $article->seo_noindex,
    'ogType' => 'article',
    'ogTitle' => $article->og_title,
    'ogDescription' => $article->og_description,
    'ogImage' => $article->share_image_url,
])

@push('meta')
    <meta property="article:published_time" content="{{ $article->published_at->toAtomString() }}">
    @if($article->category)<meta property="article:section" content="{{ $article->category->name }}">@endif
    {!! \App\Support\Seo::article($article, $site) !!}
@endpush

@section('content')
    @php($ads = \App\Support\Adsense::allowed($site, (bool) $article->seo_noindex))
    @php($body = \App\Support\Html::clean($article->body))
    @if($ads && ($slot = \App\Support\Adsense::activeSlot($site, 'article')))
        @php($body = \App\Support\Adsense::insert($body, view('partials.adsense', ['site' => $site, 'slot' => $slot, 'inArticle' => true])->render(), $site->adsense_article_position ?? \App\Support\Adsense::DEFAULT_POSITION))
    @endif
    <div class="fixed inset-x-0 top-0 z-50 h-1"><div data-progress class="h-full w-0 bg-gradient-to-r from-brand-500 to-accent"></div></div>

    @if($preview ?? false)
        <p class="bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-700">Pratinjau draf. Artikel ini belum terbit.</p>
    @endif

    <article>
        <header class="container-x max-w-4xl pt-12 text-center sm:pt-16">
            <nav class="flex items-center justify-center gap-2 text-xs text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-brand-600">Beranda</a><span>/</span>
                <a href="{{ route('articles.index') }}" class="hover:text-brand-600">Artikel</a>
                @if($article->category)<span>/</span><a href="{{ route('category.show', $article->category) }}" class="hover:text-brand-600">{{ $article->category->name }}</a>@endif
            </nav>
            <div class="mt-6">@include('partials.category-pill', ['category' => $article->category])</div>
            <h1 class="mt-5 font-serif text-3xl font-semibold leading-tight tracking-tight text-slate-900 sm:text-5xl dark:text-white">{{ $article->title }}</h1>
            @if($article->excerpt)<p class="mx-auto mt-5 max-w-2xl text-lg leading-8 text-slate-600 dark:text-slate-400">{{ $article->excerpt }}</p>@endif
            <div class="mt-8 flex items-center justify-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-accent text-sm font-bold text-white">{{ \Illuminate\Support\Str::of($article->author?->name ?? 'A')->explode(' ')->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                <div class="text-left">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $article->author?->name ?? 'Redaksi' }}</p>
                    @include('partials.meta', ['article' => $article])
                </div>
            </div>
        </header>

        <div class="container-x mt-10 max-w-5xl">
            <div class="card shadow-2xl shadow-slate-900/10">
                @include('partials.cover', ['article' => $article, 'class' => 'aspect-[21/9]', 'big' => true])
            </div>
            @if($article->image_url && ($credit = $article->image_credit))
                <p class="mt-3 text-center text-xs text-slate-400">
                    Foto: <a href="{{ $credit['halaman'] }}" target="_blank" rel="noopener nofollow" class="underline">{{ ($credit['pembuat'] ?? '') ?: 'tanpa nama' }}, {{ $credit['asal'] }}</a>.
                    Lisensi @if(! empty($credit['lisensi_url']))<a href="{{ $credit['lisensi_url'] }}" target="_blank" rel="noopener nofollow license" class="underline">{{ $credit['lisensi'] }}</a>@else{{ $credit['lisensi'] }}@endif, ukuran disesuaikan.
                </p>
            @endif
        </div>

        <div class="container-x mt-12 grid max-w-5xl gap-10 lg:grid-cols-[1fr_200px]">
            <div class="prose-blog mx-auto w-full min-w-0 max-w-2xl">{!! $body !!}</div>

            <aside class="hidden lg:block">
                <div class="sticky top-24 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Bagikan</p>
                    <a target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($article->title.' '.url()->current()) }}" class="btn w-full justify-start border border-slate-200 bg-white text-slate-700 hover:border-green-500 hover:text-green-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">WhatsApp</a>
                    <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text={{ urlencode($article->title) }}&url={{ urlencode(url()->current()) }}" class="btn w-full justify-start border border-slate-200 bg-white text-slate-700 hover:border-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">X / Twitter</a>
                    <button data-copy-link class="btn w-full justify-start border border-slate-200 bg-white text-slate-700 hover:border-brand-500 hover:text-brand-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"><span>Salin tautan</span></button>
                </div>
            </aside>
        </div>

        @if($ads && ($slot = \App\Support\Adsense::activeSlot($site, 'end')))
            <div class="container-x max-w-2xl">@include('partials.adsense', ['slot' => $slot])</div>
        @endif

        @if($article->tags->count())
            <div class="container-x mt-12 max-w-2xl">
                <div class="flex flex-wrap gap-2 border-t border-slate-200 pt-8 dark:border-slate-800">
                    @foreach($article->tags as $tag)
                        <a href="{{ route('tag.show', $tag) }}" class="pill bg-slate-100 text-slate-600 hover:bg-brand-50 hover:text-brand-700 dark:bg-slate-800 dark:text-slate-300">#{{ $tag->name }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>

    @unless($preview ?? false)
    {{-- Komentar --}}
    <section id="komentar" class="container-x mt-16 max-w-2xl scroll-mt-24">
        <h2 class="font-serif text-2xl font-semibold text-slate-900 dark:text-white">Komentar <span class="text-slate-400">({{ $comments->count() + $comments->sum(fn ($c) => $c->replies->count()) }})</span></h2>

        @if(session('status'))
            <div class="mt-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-300">{{ session('status') }}</div>
        @endif

        <div class="mt-6 space-y-4">
            @forelse($comments as $comment)
                <div class="card p-5">
                    @include('blog.comment', ['comment' => $comment])
                    @foreach($comment->replies as $reply)
                        <div class="ml-6 mt-4 border-l-2 border-brand-500/30 pl-4">@include('blog.comment', ['comment' => $reply])</div>
                    @endforeach
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada komentar. Jadilah yang pertama!</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('article.comment', $article->slug) }}" class="card mt-8 space-y-4 p-6">
            @csrf
            <h3 class="font-bold text-slate-900 dark:text-white">Tinggalkan komentar</h3>
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><input name="name" value="{{ old('name') }}" placeholder="Nama" class="input" required>@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><input type="email" name="email" value="{{ old('email') }}" placeholder="Email (tidak ditampilkan)" class="input" required>@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
            </div>
            <div><textarea name="body" rows="4" placeholder="Tulis komentar kamu…" class="input" required>{{ old('body') }}</textarea>@error('body')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <button class="btn-primary">Kirim komentar</button>
        </form>
    </section>
    @endunless

    @if($related->count())
        <section class="container-x mt-20">
            <h2 class="font-serif text-3xl font-semibold text-slate-900 dark:text-white">Baca juga</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($related as $item)
                    @include('partials.card', ['article' => $item])
                @endforeach
            </div>
        </section>
    @endif
@endsection

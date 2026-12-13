<article class="card card-hover group relative flex flex-col">
    @include('partials.cover', ['article' => $article])
    <div class="flex flex-1 flex-col p-5">
        <div class="mb-3">@include('partials.category-pill', ['category' => $article->category])</div>
        <h3 class="text-lg font-bold leading-snug text-slate-900 transition group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-500">
            <a href="{{ route('article.show', $article->slug) }}" class="after:absolute after:inset-0">{{ $article->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $article->summary }}</p>
        <div class="mt-auto pt-5">@include('partials.meta', ['article' => $article])</div>
    </div>
</article>

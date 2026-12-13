<div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
    <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('d M Y') }}</time>
    <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
    <span>{{ $article->reading_time }} menit baca</span>
    @if($article->views)
        <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
        <span>{{ number_format($article->views, 0, ',', '.') }} dibaca</span>
    @endif
</div>

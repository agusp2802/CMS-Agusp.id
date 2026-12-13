<div class="flex gap-3">
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-sm font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ mb_strtoupper(mb_substr($comment->name, 0, 1)) }}</span>
    <div>
        <p class="text-sm"><span class="font-semibold text-slate-900 dark:text-white">{{ $comment->name }}</span> <span class="text-xs text-slate-400">· {{ $comment->created_at?->diffForHumans() }}</span></p>
        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $comment->body }}</p>
    </div>
</div>

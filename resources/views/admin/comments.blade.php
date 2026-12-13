@extends('admin.layout', ['title' => 'Komentar'])

@section('content')
    <div class="flex gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-900 w-fit">
        @foreach(['pending' => 'Menunggu ('.$pendingCount.')', 'approved' => 'Disetujui', 'all' => 'Semua'] as $k => $l)
            <a href="{{ route('admin.comments.index', ['filter' => $k]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $filter === $k ? 'bg-white shadow-sm dark:bg-slate-800' : 'text-slate-500' }}">{{ $l }}</a>
        @endforeach
    </div>

    <div class="mt-6 space-y-4">
        @forelse($comments as $c)
            <div class="card p-5">
                <div class="flex flex-wrap items-start gap-4">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-slate-100 font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm"><b>{{ $c->name }}</b> <span class="text-slate-500">&lt;{{ $c->email }}&gt; · {{ $c->created_at?->diffForHumans() }}</span></p>
                        <p class="text-xs text-slate-500">pada <a href="{{ $c->article ? route('article.show', $c->article->slug).'#komentar' : '#' }}" target="_blank" class="text-brand-600 hover:underline">{{ $c->article?->title ?? '(artikel dihapus)' }}</a> @if($c->parent_id) · balasan @endif</p>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-300">{{ $c->body }}</p>
                    </div>
                    @if($c->is_approved)<span class="pill bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">Tampil</span>@else<span class="pill bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">Menunggu</span>@endif
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <form method="POST" action="{{ route('admin.comments.approve', $c) }}">@csrf @method('PATCH')<button class="btn {{ $c->is_approved ? 'border border-slate-200 dark:border-slate-700' : 'bg-emerald-600 text-white hover:bg-emerald-700' }} py-1.5">{{ $c->is_approved ? 'Sembunyikan' : '✓ Setujui' }}</button></form>
                    <button type="button" onclick="this.parentElement.nextElementSibling.classList.toggle('hidden')" class="btn border border-slate-200 py-1.5 dark:border-slate-700">Balas</button>
                    <form method="POST" action="{{ route('admin.comments.destroy', $c) }}" onsubmit="return confirm('Hapus komentar ini?')" class="ml-auto">@csrf @method('DELETE')<button class="text-sm text-rose-600 hover:underline">Hapus</button></form>
                </div>
                <form method="POST" action="{{ route('admin.comments.reply', $c) }}" class="mt-3 hidden space-y-2">
                    @csrf
                    <textarea name="body" rows="3" class="input" placeholder="Tulis balasan… (komentar asli ikut disetujui)" required></textarea>
                    <button class="btn-primary py-2">Kirim balasan</button>
                </form>
            </div>
        @empty
            <div class="card p-12 text-center text-sm text-slate-500">Tidak ada komentar di sini. 🎉</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $comments->links() }}</div>
@endsection

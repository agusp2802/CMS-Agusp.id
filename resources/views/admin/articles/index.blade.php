@extends('admin.layout', ['title' => 'Artikel'])

@section('content')
    @php($current = request('status'))
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-900">
            @foreach(['' => 'Semua', 'published' => 'Terbit', 'draft' => 'Draf', 'archived' => 'Arsip', 'trash' => 'Sampah'] as $key => $label)
                <a href="{{ route('admin.articles.index', array_filter(['status' => $key, 'q' => request('q')])) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ (string) $current === (string) $key ? 'bg-white shadow-sm dark:bg-slate-800' : 'text-slate-500 hover:text-slate-800 dark:hover:text-white' }}">
                    {{ $label }} <span class="text-slate-400">{{ $key === '' ? $counts->except('trash')->sum() : ($counts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
        <form class="flex gap-2">
            @if($current)<input type="hidden" name="status" value="{{ $current }}">@endif
            <select name="category" class="input w-40" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <input name="q" value="{{ request('q') }}" placeholder="Cari judul…" class="input w-48">
        </form>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800">
                <tr><th class="px-5 py-3">Judul</th><th class="px-3 py-3">Kategori</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Dibaca</th><th class="px-3 py-3">Tanggal</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($articles as $a)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="max-w-md px-5 py-3">
                            @if($a->trashed())
                                <span class="font-semibold text-slate-400 line-through">{{ $a->title }}</span>
                            @else
                                <a href="{{ route('admin.articles.edit', $a) }}" class="font-semibold text-slate-900 hover:text-brand-600 dark:text-white">{{ $a->title }}</a>
                            @endif
                            <p class="truncate text-xs text-slate-500">/artikel/{{ $a->slug }}</p>
                        </td>
                        <td class="px-3 py-3"><span class="inline-flex items-center gap-1.5 whitespace-nowrap"><span class="h-2 w-2 rounded-full" style="background: {{ $a->category?->accent }}"></span>{{ $a->category?->name }}</span></td>
                        <td class="px-3 py-3">@include('admin.partials.status', ['status' => $a->status])</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($a->views, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ ($a->published_at ?? $a->created_at)?->translatedFormat('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-right">
                            @if($a->trashed())
                                <form method="POST" action="{{ route('admin.articles.restore', $a->id) }}" class="inline">@csrf<button class="text-sm font-semibold text-brand-600">Pulihkan</button></form>
                            @else
                                @if($a->status === 'published')<a href="{{ route('article.show', $a->slug) }}" target="_blank" class="mr-3 text-slate-500 hover:text-slate-900">Lihat</a>@endif
                                <a href="{{ route('admin.articles.edit', $a) }}" class="mr-3 font-semibold text-brand-600">Sunting</a>
                                <form method="POST" action="{{ route('admin.articles.destroy', $a) }}" class="inline" onsubmit="return confirm('Pindahkan artikel ini ke sampah?')">@csrf @method('DELETE')<button class="text-rose-600 hover:text-rose-700">Hapus</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Tidak ada artikel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $articles->links() }}</div>
@endsection

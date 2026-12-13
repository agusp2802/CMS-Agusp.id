@extends('admin.layout', ['title' => 'Tag'])

@section('content')
    <p class="text-sm text-slate-500">Tag baru dibuat otomatis saat menulis artikel. Di sini kamu bisa mengganti nama atau menghapusnya.</p>
    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($tags as $t)
            <div class="card flex items-center gap-2 p-3">
                <form method="POST" action="{{ route('admin.tags.update', $t) }}" class="flex flex-1 items-center gap-2">
                    @csrf @method('PUT')
                    <span class="text-slate-400">#</span>
                    <input name="name" value="{{ $t->name }}" class="min-w-0 flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 text-sm font-medium outline-none hover:border-slate-200 focus:border-brand-500 dark:hover:border-slate-700" onchange="this.form.submit()">
                    <span class="pill bg-slate-100 text-slate-500 dark:bg-slate-800">{{ $t->articles_count }}</span>
                </form>
                <form method="POST" action="{{ route('admin.tags.destroy', $t) }}" onsubmit="return confirm('Hapus tag #{{ $t->name }}?')">@csrf @method('DELETE')<button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" title="Hapus">✕</button></form>
            </div>
        @endforeach
    </div>
@endsection

@extends('admin.layout', ['title' => 'Kategori'])

@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_340px]">
    <div class="space-y-3">
        @foreach($categories as $c)
            <details class="card group">
                <summary class="flex cursor-pointer list-none items-center gap-4 p-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm font-bold text-white" style="background: {{ $c->accent }}">{{ mb_substr($c->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1"><p class="font-semibold">{{ $c->name }}</p><p class="truncate text-xs text-slate-500">{{ $c->description ?: '—' }}</p></div>
                    <span class="pill bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $c->articles_count }} artikel</span>
                    <span class="text-sm font-semibold text-brand-600 group-open:hidden">Sunting</span>
                </summary>
                <div class="border-t border-slate-200 p-5 dark:border-slate-800">
                    <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="grid gap-3 sm:grid-cols-[1fr_auto]">
                        @csrf @method('PUT')
                        <input name="name" value="{{ $c->name }}" class="input" required>
                        <input type="color" name="color" value="{{ $c->accent }}" class="h-11 w-16 cursor-pointer rounded-xl border border-slate-200 dark:border-slate-700">
                        <textarea name="description" rows="2" class="input sm:col-span-2" placeholder="Deskripsi">{{ $c->description }}</textarea>
                        <div class="flex items-center gap-3 sm:col-span-2"><button class="btn-primary">Simpan</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="mt-3" onsubmit="return confirm('Hapus kategori {{ $c->name }}?')">@csrf @method('DELETE')<button class="text-sm text-rose-600 hover:underline">Hapus kategori</button></form>
                </div>
            </details>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card h-fit space-y-3 p-5">
        @csrf
        <h3 class="font-bold">Kategori baru</h3>
        <input name="name" placeholder="Nama kategori" class="input" required>
        <textarea name="description" rows="3" placeholder="Deskripsi (opsional)" class="input"></textarea>
        <label class="flex items-center gap-3 text-sm">Warna <input type="color" name="color" value="#6366f1" class="h-9 w-14 cursor-pointer rounded-lg border border-slate-200"></label>
        <button class="btn-primary w-full">Tambah</button>
    </form>
</div>
@endsection

@extends('admin.layout', ['title' => $page->exists ? 'Sunting Halaman' : 'Halaman Baru'])

@section('content')
<form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="grid gap-6 xl:grid-cols-[1fr_320px]">
    @csrf
    @if($page->exists) @method('PUT') @endif
    <div class="min-w-0 space-y-5">
        <input name="title" value="{{ old('title', $page->title) }}" placeholder="Judul halaman…" required class="w-full bg-transparent font-serif text-3xl font-semibold outline-none placeholder:text-slate-300 sm:text-4xl dark:placeholder:text-slate-700">
        <div class="flex items-center gap-2 text-sm text-slate-500"><span>{{ url('/') }}/</span><input name="slug" value="{{ old('slug', $page->slug) }}" placeholder="otomatis-dari-judul" class="flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 outline-none hover:border-slate-200 focus:border-brand-500"></div>
        @include('admin.partials.editor', ['value' => old('body', $page->body)])
    </div>
    <aside class="space-y-5">
        <div class="card space-y-4 p-5 xl:sticky xl:top-24">
            <div>
                <label class="mb-1.5 block text-sm font-semibold">Status</label>
                <select name="status" class="input">
                    <option value="draft" @selected(old('status', $page->status) === 'draft')>Draf</option>
                    <option value="published" @selected(old('status', $page->status) === 'published')>Terbitkan</option>
                </select>
            </div>
            <input name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" placeholder="Meta title (opsional)" class="input">
            <textarea name="meta_description" rows="3" placeholder="Meta description (opsional)" class="input">{{ old('meta_description', $page->meta_description) }}</textarea>
            <button class="btn-primary w-full">Simpan</button>
            @if($page->exists)
                <button form="delete-page" class="w-full text-sm text-rose-600 hover:underline">Hapus halaman</button>
            @endif
        </div>
    </aside>
</form>
@if($page->exists)
    <form id="delete-page" method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Hapus halaman ini?')">@csrf @method('DELETE')</form>
@endif
@endsection

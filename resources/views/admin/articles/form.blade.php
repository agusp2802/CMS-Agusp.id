@extends('admin.layout', ['title' => $article->exists ? 'Sunting Artikel' : 'Tulis Artikel'])

@section('content')
<form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[1fr_340px]">
    @csrf
    @if($article->exists) @method('PUT') @endif

    <div class="min-w-0 space-y-5">
        <input name="title" value="{{ old('title', $article->title) }}" placeholder="Judul artikel…" required
               class="w-full bg-transparent font-serif text-3xl font-semibold text-slate-900 outline-none placeholder:text-slate-300 sm:text-4xl dark:text-white dark:placeholder:text-slate-700">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <span>{{ url('/artikel') }}/</span>
            <input name="slug" value="{{ old('slug', $article->slug) }}" placeholder="otomatis-dari-judul" class="flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 outline-none hover:border-slate-200 focus:border-brand-500 dark:hover:border-slate-700">
        </div>
        <textarea name="excerpt" rows="2" placeholder="Ringkasan singkat (tampil di kartu artikel & hasil pencarian)…" class="input resize-none">{{ old('excerpt', $article->excerpt) }}</textarea>
        @include('admin.partials.editor', ['value' => old('body', $article->body)])
    </div>

    <aside class="space-y-5">
        <div class="card space-y-4 p-5 xl:sticky xl:top-24">
            <div>
                <label class="mb-1.5 block text-sm font-semibold">Status</label>
                <select name="status" class="input">
                    @foreach(['draft' => 'Draf', 'published' => 'Terbitkan', 'archived' => 'Arsip'] as $k => $l)
                        <option value="{{ $k }}" @selected(old('status', $article->status) === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold">Tanggal terbit</label>
                <input type="datetime-local" name="published_at" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}" class="input">
                <p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai waktu sekarang. Isi tanggal di masa depan untuk menjadwalkan.</p>
            </div>
            <div class="flex gap-2">
                <button class="btn-primary flex-1">{{ $article->exists ? 'Simpan perubahan' : 'Simpan' }}</button>
                @if($article->exists && $article->status === 'published')
                    <a href="{{ route('article.show', $article->slug) }}" target="_blank" class="btn border border-slate-200 dark:border-slate-700">Lihat</a>
                @endif
            </div>
        </div>

        <div class="card space-y-4 p-5">
            <div>
                <label class="mb-1.5 block text-sm font-semibold">Kategori</label>
                <select name="category_id" class="input" required>
                    <option value="">Pilih kategori…</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $article->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold">Tag</label>
                <input name="tags" list="tag-list" value="{{ old('tags', $article->tags->pluck('name')->implode(', ')) }}" placeholder="laravel, tutorial, seo" class="input">
                <datalist id="tag-list">@foreach($allTags as $t)<option value="{{ $t }}">@endforeach</datalist>
                <p class="mt-1 text-xs text-slate-500">Pisahkan dengan koma. Tag baru dibuat otomatis.</p>
            </div>
        </div>

        <div class="card p-5">
            <label class="mb-2 block text-sm font-semibold">Gambar sampul</label>
            @if($article->image_url)
                <img src="{{ $article->image_url }}" class="mb-3 aspect-video w-full rounded-xl object-cover" alt="">
                <label class="mb-3 flex items-center gap-2 text-sm text-rose-600"><input type="checkbox" name="remove_image" value="1"> Hapus gambar ini</label>
            @elseif($article->featured_image)
                <p class="mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">File gambar lama tidak ditemukan. Unggah ulang di sini.</p>
            @endif
            <input type="file" name="featured_image" accept="image/*" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 dark:file:bg-brand-500/15 dark:file:text-brand-100"
                   onchange="const p=this.nextElementSibling; if(this.files[0]){p.src=URL.createObjectURL(this.files[0]); p.classList.remove('hidden')}">
            <img class="mt-3 hidden aspect-video w-full rounded-xl object-cover" alt="">
            <p class="mt-1 text-xs text-slate-500">JPG/PNG/WebP, maksimal 4 MB.</p>
        </div>

        <details class="card p-5" @if($errors->hasAny(['meta_title', 'meta_description', 'canonical_url'])) open @endif>
            <summary class="cursor-pointer text-sm font-semibold">SEO</summary>
            <div class="mt-4 space-y-3">
                <input name="meta_title" value="{{ old('meta_title', $article->meta_title) }}" placeholder="Meta title (opsional)" class="input">
                <textarea name="meta_description" rows="3" placeholder="Meta description (opsional)" class="input">{{ old('meta_description', $article->meta_description) }}</textarea>
                <input name="canonical_url" value="{{ old('canonical_url', $article->canonical_url) }}" placeholder="Canonical URL (opsional)" class="input">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seo_noindex" value="1" @checked(old('seo_noindex', $article->seo_noindex))> Jangan diindeks mesin pencari</label>
            </div>
        </details>

        @if($revisions->count())
            <div class="card p-5">
                <p class="text-sm font-semibold">Riwayat revisi</p>
                <ul class="mt-3 space-y-2 text-xs text-slate-500">
                    @foreach($revisions as $r)<li>Versi {{ $r->version }} · {{ \Illuminate\Support\Carbon::parse($r->created_at)->diffForHumans() }}</li>@endforeach
                </ul>
            </div>
        @endif
    </aside>
</form>
@endsection

@extends('admin.layout', ['title' => $product->exists ? 'Sunting Produk' : 'Produk Baru'])

@section('content')
<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[1fr_360px]">
    @csrf
    @if($product->exists) @method('PUT') @endif
    <div class="min-w-0 space-y-5">
        <input name="name" value="{{ old('name', $product->name) }}" placeholder="Nama produk…" required class="w-full bg-transparent font-serif text-3xl font-semibold outline-none placeholder:text-slate-300 sm:text-4xl dark:placeholder:text-slate-700">
        <div class="flex items-center gap-2 text-sm text-slate-500"><span>{{ url('/produk') }}/</span><input name="slug" value="{{ old('slug', $product->slug) }}" placeholder="otomatis-dari-nama" class="flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 outline-none hover:border-slate-200 focus:border-brand-500"></div>
        <input name="tagline" value="{{ old('tagline', $product->tagline) }}" placeholder="Tagline singkat, mis. “Template landing page Laravel siap jual”" class="input">

        <div class="card p-5">
            <label class="text-sm font-semibold">Fitur / isi paket <span class="font-normal text-slate-500">(satu per baris, tampil sebagai daftar centang)</span></label>
            <textarea name="features" rows="5" class="input mt-2" placeholder="Source code lengkap Laravel 12&#10;Dokumentasi instalasi&#10;Update gratis 1 tahun">{{ old('features', implode("\n", $product->features ?? [])) }}</textarea>
        </div>

        <div>
            <p class="mb-2 text-sm font-semibold">Deskripsi lengkap</p>
            @include('admin.partials.editor', ['value' => old('description', $product->description), 'name' => 'description'])
        </div>
    </div>

    <aside class="space-y-5">
        <div class="card space-y-4 p-5">
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-semibold">Status
                    <select name="status" class="input mt-1.5">
                        <option value="draft" @selected(old('status', $product->status) === 'draft')>Draf</option>
                        <option value="published" @selected(old('status', $product->status) === 'published')>Terbitkan</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold">Jenis
                    <select name="type" class="input mt-1.5">
                        @foreach(\App\Models\Product::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type', $product->type) === $k)>{{ $l }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold">Harga (Rp)<input type="number" min="0" step="1000" name="price" value="{{ old('price', $product->price) }}" class="input mt-1.5" required></label>
                <label class="block text-sm font-semibold">Harga promo<input type="number" min="0" step="1000" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" placeholder="opsional" class="input mt-1.5"></label>
            </div>
            <p class="text-xs text-slate-500">Isi harga 0 untuk produk gratis (tautan unduhan langsung muncul tanpa pembayaran).</p>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> ⭐ Jadikan produk unggulan</label>
            <button class="btn-primary w-full">{{ $product->exists ? 'Simpan perubahan' : 'Simpan produk' }}</button>
            @if($product->exists && $product->status === 'published')<a href="{{ route('store.show', $product) }}" target="_blank" class="btn w-full border border-slate-200 dark:border-slate-700">Lihat halaman produk ↗</a>@endif
        </div>

        <div class="card space-y-3 p-5">
            <p class="text-sm font-semibold">File produk 🔒</p>
            @if($product->file_path)
                <div class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">📎 {{ $product->file_name }}</div>
                <label class="flex items-center gap-2 text-sm text-rose-600"><input type="checkbox" name="remove_file" value="1"> Hapus file ini</label>
            @endif
            <input type="file" name="product_file" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
            <p class="text-xs text-slate-500">Disimpan privat (tidak bisa diakses publik), hanya dapat diunduh pembeli yang sudah lunas. Maks. 200 MB, tergantung batas upload PHP di MAMP.</p>
            <label class="block text-sm font-medium">atau tautan pengiriman<input name="delivery_url" value="{{ old('delivery_url', $product->delivery_url) }}" placeholder="https://drive.google.com/…" class="input mt-1.5"></label>
            <p class="text-xs text-slate-500">Dipakai bila tidak ada file, mis. folder Google Drive atau undangan kelas.</p>
        </div>

        <div class="card space-y-3 p-5">
            <p class="text-sm font-semibold">Gambar sampul</p>
            @if($product->cover_url)
                <img src="{{ $product->cover_url }}" class="aspect-[4/3] w-full rounded-xl object-cover" alt="">
                <label class="flex items-center gap-2 text-sm text-rose-600"><input type="checkbox" name="remove_cover" value="1"> Hapus gambar</label>
            @endif
            <input type="file" name="cover_image" accept="image/*" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
        </div>

        <details class="card p-5">
            <summary class="cursor-pointer text-sm font-semibold">Lainnya (demo, versi, urutan, SEO)</summary>
            <div class="mt-4 space-y-3">
                <input name="demo_url" value="{{ old('demo_url', $product->demo_url) }}" placeholder="URL demo (opsional)" class="input">
                <div class="grid grid-cols-2 gap-3">
                    <input name="version" value="{{ old('version', $product->version) }}" placeholder="Versi, mis. 1.0" class="input">
                    <input type="number" name="sort_order" value="{{ old('sort_order', $product->sort_order) }}" placeholder="Urutan" class="input">
                </div>
                <input name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" placeholder="Meta title" class="input">
                <textarea name="meta_description" rows="2" placeholder="Meta description" class="input">{{ old('meta_description', $product->meta_description) }}</textarea>
            </div>
        </details>

        @if($product->exists)
            <button form="delete-product" class="w-full text-sm text-rose-600 hover:underline">Hapus produk</button>
        @endif
    </aside>
</form>
@if($product->exists)
    <form id="delete-product" method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini? Riwayat pesanan tetap tersimpan.')">@csrf @method('DELETE')</form>
@endif
@endsection

@extends('admin.layout', ['title' => 'Pengaturan'])

@section('content')
@php($f = fn ($k) => old($k, $setting->$k))
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
    @csrf @method('PUT')
    <div class="card p-6">
        <h3 class="font-bold">Identitas situs</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium">Nama situs<input name="site_name" value="{{ $f('site_name') }}" class="input mt-1.5" required></label>
            <label class="block text-sm font-medium">Tagline (judul besar beranda)<input name="site_tagline" value="{{ $f('site_tagline') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium md:col-span-2">Deskripsi<input name="site_description" value="{{ $f('site_description') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium">Placeholder pencarian<input name="search_placeholder" value="{{ $f('search_placeholder') }}" class="input mt-1.5"></label>
        </div>
    </div>
    <div class="card p-6">
        <h3 class="font-bold">SEO beranda</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium">Judul SEO<input name="seo_home_title" value="{{ $f('seo_home_title') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium">Deskripsi SEO<input name="seo_home_description" value="{{ $f('seo_home_description') }}" class="input mt-1.5"></label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seo_indexing_enabled" value="1" @checked($f('seo_indexing_enabled'))> Izinkan mesin pencari mengindeks situs</label>
        </div>
    </div>
    <div class="card p-6">
        <h3 class="font-bold">Kontak, footer & sosial media</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium">Email<input name="contact_email" value="{{ $f('contact_email') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium">Telepon<input name="contact_phone" value="{{ $f('contact_phone') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium md:col-span-2">Alamat<input name="contact_address" value="{{ $f('contact_address') }}" class="input mt-1.5"></label>
            <label class="block text-sm font-medium md:col-span-2">Tentang (footer)<textarea name="footer_about" rows="2" class="input mt-1.5">{{ $f('footer_about') }}</textarea></label>
            <label class="block text-sm font-medium">Teks hak cipta<input name="footer_copyright" value="{{ $f('footer_copyright') }}" class="input mt-1.5"></label>
            @foreach(['social_instagram' => 'Instagram', 'social_x' => 'X / Twitter', 'social_github' => 'GitHub', 'social_linkedin' => 'LinkedIn'] as $k => $l)
                <label class="block text-sm font-medium">{{ $l }} (URL)<input name="{{ $k }}" value="{{ $f($k) }}" placeholder="https://" class="input mt-1.5"></label>
            @endforeach
        </div>
    </div>
    <div class="card p-6" id="toko">
        <h3 class="font-bold">Toko & pembayaran</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" name="store_enabled" value="1" @checked($setting->store_enabled ?? true)> Aktifkan toko produk digital (menu “Produk” & halaman /produk)</label>
            <label class="block text-sm font-medium md:col-span-2">Instruksi pembayaran (tampil di halaman pesanan)
                <textarea name="payment_instructions" rows="5" class="input mt-1.5" placeholder="Transfer ke:&#10;BCA 1234567890 a.n. Agus P&#10;atau scan QRIS / e-wallet DANA 08xx…">{{ $f('payment_instructions') }}</textarea>
            </label>
            <label class="block text-sm font-medium">Nomor WhatsApp penjual<input name="whatsapp_number" value="{{ $f('whatsapp_number') }}" placeholder="6281234567890" class="input mt-1.5"></label>
            <p class="self-end text-xs text-slate-500">Pakai format internasional tanpa “+”, mis. 6281234567890. Dipakai untuk tombol konfirmasi pembayaran.</p>
        </div>
    </div>
    <button class="btn-primary">Simpan pengaturan</button>
</form>

<div id="menu" class="mt-10 grid gap-6 lg:grid-cols-2">
    @foreach($menus as $menu)
        <div class="card p-6">
            <h3 class="font-bold">{{ $menu->name }} <span class="text-xs font-normal text-slate-500">({{ $menu->location }})</span></h3>
            <div class="mt-4 space-y-2">
                @foreach($menu->items as $item)
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.menus.items.update', $item) }}" class="flex flex-1 gap-2">
                            @csrf @method('PUT')
                            <input name="order" type="number" value="{{ $item->order }}" class="input w-16 px-2" title="Urutan">
                            <input name="label" value="{{ $item->label }}" class="input">
                            <input name="url" value="{{ $item->url }}" class="input">
                            <button class="rounded-lg px-2 text-sm font-semibold text-brand-600">Simpan</button>
                        </form>
                        <form method="POST" action="{{ route('admin.menus.items.destroy', $item) }}" onsubmit="return confirm('Hapus item menu?')">@csrf @method('DELETE')<button class="px-1 text-slate-400 hover:text-rose-600">✕</button></form>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="mt-4 flex gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                @csrf
                <input name="label" placeholder="Label" class="input" required>
                <input name="url" placeholder="/kategori/karier" class="input" required>
                <button class="btn-primary shrink-0 py-2">Tambah</button>
            </form>
        </div>
    @endforeach
</div>
@endsection

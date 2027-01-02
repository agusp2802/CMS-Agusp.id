@extends('admin.layout', ['title' => 'Pengaturan'])

@section('content')
@php($f = fn ($k) => old($k, $setting->$k))
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf @method('PUT')
    <div class="card p-6" id="logo">
        <h3 class="font-bold">Logo & ikon situs</h3>
        <p class="mt-1 text-sm text-slate-500">Tampil di header dan footer semua tema, tab browser, ikon HP, dan data logo untuk Google. PNG berlatar transparan paling bagus. SVG tidak diterima demi keamanan.</p>
        @php($logo = \App\Support\Branding::logo($setting))
        @php($logoDark = \App\Support\Branding::logoDark($setting))
        @php($customIcon = \App\Support\Branding::hasCustomIcon($setting))
        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-sm font-semibold">Logo (latar terang)</p>
                <div class="mt-3 grid h-20 place-items-center rounded-xl bg-white px-4 ring-1 ring-slate-100">@if($logo)<img src="{{ $logo }}" alt="Logo sekarang" class="max-h-12 max-w-full">@else<span class="text-xs text-slate-400">Belum ada. Dipakai huruf “{{ mb_strtolower(mb_substr($setting->site_name, 0, 2)) }}” + nama situs.</span>@endif</div>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                @error('logo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs text-slate-500">Logo mendatar, tinggi minimal 120 px. Nama situs di header diganti logo ini.</p>
                @if($logo)<label class="mt-2 flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="remove_logo" value="1"> Hapus logo</label>@endif
            </div>
            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-sm font-semibold">Logo mode gelap <span class="font-normal text-slate-400">(opsional)</span></p>
                <div class="mt-3 grid h-20 place-items-center rounded-xl bg-slate-900 px-4">@if($logoDark)<img src="{{ $logoDark }}" alt="Logo gelap sekarang" class="max-h-12 max-w-full">@elseif($logo)<img src="{{ $logo }}" alt="" class="max-h-12 max-w-full">@else<span class="text-xs text-slate-500">Belum ada</span>@endif</div>
                <input type="file" name="logo_dark" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                @error('logo_dark')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs text-slate-500">Biasanya versi putih. Kosong = logo biasa dipakai juga di mode gelap.</p>
                @if($logoDark)<label class="mt-2 flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="remove_logo_dark" value="1"> Hapus logo gelap</label>@endif
            </div>
            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-sm font-semibold">Favicon / ikon situs</p>
                <div class="mt-3 flex h-20 items-center justify-center gap-4 rounded-xl bg-slate-50 dark:bg-slate-800"><img src="{{ \App\Support\Branding::icon(192, $setting) }}" alt="Ikon sekarang" class="h-14 w-14 rounded-xl"><img src="{{ \App\Support\Branding::icon(32, $setting) }}" alt="" class="h-4 w-4"></div>
                <input type="file" name="favicon" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                @error('favicon')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs text-slate-500">Gambar persegi, disarankan 512×512 px. Otomatis dibuat ukuran 32, 180, 192, dan 512.</p>
                @if($customIcon)<label class="mt-2 flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="remove_favicon" value="1"> Kembali ke ikon bawaan</label>@endif
            </div>
        </div>
    </div>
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
            <label class="block text-sm font-medium md:col-span-2">Kode verifikasi Google Search Console<input name="seo_google_site_verification" value="{{ $f('seo_google_site_verification') }}" placeholder="Tempel kode atau seluruh tag meta google-site-verification" class="input mt-1.5"></label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seo_indexing_enabled" value="1" @checked($f('seo_indexing_enabled'))> Izinkan mesin pencari mengindeks situs</label>
        </div>
    </div>
    @if(auth()->user()->role === 'admin')
    <div class="card p-6" id="adsense">
        <h3 class="font-bold">Iklan Google AdSense</h3>
        <p class="mt-2 text-sm text-slate-500">ID penerbit dan unit iklan sekarang diatur di halaman <a href="{{ route('admin.ads') }}" class="font-semibold text-brand-600">Iklan</a>.</p>
    </div>
    @endif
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

        <h4 class="mt-8 border-t border-slate-100 pt-6 font-bold dark:border-slate-800">Metode pembayaran</h4>
        @error('manual_transfer_enabled')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="manual_transfer_enabled" value="1" @checked(old('manual_transfer_enabled', $setting->manual_transfer_enabled ?? true))> Transfer manual + unggah bukti (diverifikasi admin)</label>

        <div class="mt-4 rounded-2xl border border-slate-200 p-5 dark:border-slate-700">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="midtrans_enabled" value="1" @checked(old('midtrans_enabled', $setting->midtrans_enabled))> Midtrans Snap (VA bank, QRIS, GoPay/ShopeePay, kartu kredit)</label>
                <span class="pill {{ $setting->midtrans_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $setting->midtrans_enabled ? ($setting->midtrans_production ? 'Aktif · Produksi' : 'Aktif · Sandbox') : 'Nonaktif' }}</span>
            </div>
            @error('midtrans_server_key')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <label class="block text-sm font-medium">Mode
                    <select name="midtrans_production" class="input mt-1.5">
                        <option value="0" @selected(! old('midtrans_production', $setting->midtrans_production))>Sandbox (uji coba, uang tidak sungguhan)</option>
                        <option value="1" @selected(old('midtrans_production', $setting->midtrans_production))>Produksi (transaksi sungguhan)</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Merchant ID <span class="font-normal text-slate-400">(opsional)</span><input name="midtrans_merchant_id" value="{{ old('midtrans_merchant_id', $setting->midtrans_merchant_id) }}" placeholder="G123456789" class="input mt-1.5" autocomplete="off"></label>
                <label class="block text-sm font-medium">Client Key<input name="midtrans_client_key" value="{{ old('midtrans_client_key', $setting->midtrans_client_key) }}" placeholder="SB-Mid-client-…" class="input mt-1.5 font-mono text-xs" autocomplete="off"></label>
                <label class="block text-sm font-medium">Server Key
                    <input type="password" name="midtrans_server_key" value="" placeholder="{{ filled($setting->getRawOriginal('midtrans_server_key')) ? '•••••••• tersimpan (kosongkan untuk tetap memakai)' : 'SB-Mid-server-…' }}" class="input mt-1.5 font-mono text-xs" autocomplete="new-password">
                    @if(filled($setting->getRawOriginal('midtrans_server_key')))<span class="mt-1.5 flex items-center gap-2 text-xs font-normal text-slate-500"><input type="checkbox" name="midtrans_clear_server_key" value="1"> Hapus server key tersimpan</span>@endif
                </label>
            </div>
            <div class="mt-4 rounded-xl bg-slate-50 p-4 text-xs leading-6 text-slate-600 dark:bg-slate-800/60 dark:text-slate-400">
                Ambil kunci di dashboard Midtrans → <b>Settings → Access Keys</b> (sandbox & produksi punya kunci berbeda). Server key disimpan terenkripsi dan tidak pernah ditampilkan lagi.<br>
                Lalu di <b>Settings → Payment → Notification URL</b> isi: <code class="select-all rounded bg-white px-1.5 py-0.5 dark:bg-slate-900">{{ route('midtrans.notify') }}</code><br>
                Alamat itu harus bisa diakses dari internet (HTTPS). Selama di localhost, status pesanan tetap diperbarui otomatis saat pembeli kembali ke halaman pesanan.
            </div>
        </div>
    </div>
    <button class="btn-primary">Simpan pengaturan</button>
</form>

@if(auth()->user()->role === 'admin')
<div id="otomatisasi" class="card mt-10 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="font-bold">Otomatisasi konten (n8n)</h3>
        <span class="pill {{ $setting->automation_token_hash ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $setting->automation_token_hash ? 'Token aktif sejak '.$setting->automation_token_created_at?->translatedFormat('d M Y H:i') : 'Belum ada token' }}</span>
    </div>
    <p class="mt-2 text-sm text-slate-500">Token ini dipakai n8n untuk menyimpan draf artikel dan menerbitkannya atas perintahmu di Telegram. Token hanya berlaku untuk artikel buatan otomatisasi.</p>
    @if(session('automation_token'))
        <label class="mt-4 block text-sm font-medium">Token baru (salin sekarang)
            <input readonly value="{{ session('automation_token') }}" onclick="this.select()" class="input mt-1.5 font-mono text-xs">
        </label>
    @endif
    <div class="mt-4 flex flex-wrap items-center gap-4">
        <form method="POST" action="{{ route('admin.settings.automation') }}" @if($setting->automation_token_hash) onsubmit="return confirm('Token lama langsung tidak berlaku. Lanjutkan?')" @endif>@csrf<button class="btn-primary">{{ $setting->automation_token_hash ? 'Ganti token' : 'Buat token' }}</button></form>
        @if($setting->automation_token_hash)
            <form method="POST" action="{{ route('admin.settings.automation') }}" onsubmit="return confirm('Cabut token? Otomatisasi akan berhenti.')">@csrf<input type="hidden" name="cabut" value="1"><button class="text-sm font-semibold text-rose-600">Cabut token</button></form>
        @endif
    </div>
</div>
@endif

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

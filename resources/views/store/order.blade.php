@extends('layouts.app', ['title' => 'Pesanan '.$order->code])

@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    @php($p = $order->product)
    @php($steps = ['pending' => 1, 'awaiting_review' => 2, 'paid' => 3, 'cancelled' => 0])
    @php($step = $steps[$order->status] ?? 1)
    <section class="container-x max-w-3xl pt-12">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Pesanan {{ $order->code }}</p>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-slate-900 sm:text-4xl dark:text-white">
            @if($order->is_paid) Terima kasih, pesanan kamu siap! 🎉
            @elseif($order->status === 'cancelled') Pesanan dibatalkan
            @elseif($order->status === 'awaiting_review') Pembayaran sedang diverifikasi
            @else Selesaikan pembayaran @endif
        </h1>
        <p class="mt-2 text-sm text-slate-500">Pesanan ini juga tersimpan di <a href="{{ route('customer.account') }}" class="text-brand-600 hover:underline">Akun saya</a>. Tautan halaman ini bersifat pribadi.</p>

        @if(session('status'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif

        @if($order->status !== 'cancelled')
            <ol class="mt-8 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                @foreach(['Pesanan dibuat', 'Pembayaran dicek', 'Siap diunduh'] as $i => $label)
                    <li class="rounded-xl px-2 py-3 {{ $step >= $i + 1 ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">{{ $i + 1 }}. {{ $label }}</li>
                @endforeach
            </ol>
        @endif

        <div class="card mt-8 divide-y divide-slate-100 dark:divide-slate-800">
            <div class="flex items-center gap-4 p-5">
                <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent font-bold text-white">{{ mb_substr($p->name, 0, 1) }}</div>
                <div class="min-w-0 flex-1"><p class="font-bold text-slate-900 dark:text-white">{{ $p->name }}</p><p class="text-xs text-slate-500">{{ $p->type_label }} · atas nama {{ $order->buyer_name }} ({{ $order->buyer_email }})</p></div>
                <p class="text-lg font-extrabold">{{ \App\Models\Product::rupiah($order->amount) }}</p>
            </div>

            @if($order->is_paid)
                <div class="p-5 text-center">
                    <a href="{{ route('order.download', $order->download_token) }}" class="btn-primary px-8 py-3 text-base">⬇ {{ $p->file_path ? 'Unduh '.($p->file_name ?: 'file') : 'Buka akses produk' }}</a>
                    <p class="mt-3 text-xs text-slate-500">Tautan ini bisa dipakai kembali kapan saja.</p>
                </div>
            @elseif($order->payment_method === 'midtrans' && $order->status !== 'cancelled')
                <div class="space-y-4 p-5 text-center">
                    <h2 class="font-bold">Bayar online lewat Midtrans</h2>
                    <p class="text-sm text-slate-500">Pilih VA bank, QRIS, GoPay/ShopeePay, atau kartu. Status pesanan berubah jadi lunas otomatis setelah pembayaran berhasil.</p>
                    @if($order->gateway_status && $order->gateway_status !== 'pending')<p class="text-xs text-slate-400">Status Midtrans: {{ $order->gateway_status }}</p>@endif
                    <form method="POST" action="{{ route('order.pay', ['code' => $order->code, 't' => $order->download_token]) }}">
                        @csrf <input type="hidden" name="payment_method" value="midtrans">
                        <button class="btn-primary px-8 py-3 text-base">{{ $order->gateway_url ? 'Lanjutkan pembayaran' : 'Bayar sekarang' }}</button>
                    </form>
                    <a href="{{ request()->fullUrl() }}" class="inline-block text-xs text-brand-600 hover:underline">Sudah bayar? Muat ulang status</a>
                </div>
            @elseif($order->status !== 'cancelled')
                <div class="space-y-4 p-5">
                    <h2 class="font-bold">Cara bayar</h2>
                    <div class="rounded-xl bg-slate-50 p-4 text-sm leading-7 whitespace-pre-line text-slate-700 dark:bg-slate-800/60 dark:text-slate-300">{{ $site->payment_instructions ?: 'Instruksi pembayaran belum diatur. Silakan hubungi penjual.' }}</div>
                    <p class="text-sm">Transfer tepat <b>{{ \App\Models\Product::rupiah($order->amount) }}</b> dan sertakan kode <b class="font-mono">{{ $order->code }}</b> di berita transfer.</p>
                    <form method="POST" action="{{ route('order.proof', ['code' => $order->code, 't' => $order->download_token]) }}" enctype="multipart/form-data" class="rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-700">
                        @csrf
                        <label class="text-sm font-semibold">{{ $order->payment_proof ? 'Ganti bukti pembayaran' : 'Unggah bukti pembayaran' }}</label>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <input type="file" name="payment_proof" accept="image/*,application/pdf" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                            <button class="btn-primary py-2">Kirim</button>
                        </div>
                    </form>
                    @if($site->whatsapp_number)
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp_number) }}?text={{ urlencode('Halo, saya sudah bayar pesanan '.$order->code.' ('.$p->name.')') }}" target="_blank" rel="noopener" class="btn w-full bg-emerald-600 text-white hover:bg-emerald-700">Konfirmasi via WhatsApp</a>
                    @endif
                </div>
            @endif
        </div>

        @php($others = collect($methods)->except($order->status === 'cancelled' ? [] : [$order->payment_method]))
        @if(! $order->is_paid && $order->amount > 0 && $order->status !== 'awaiting_review' && $others->isNotEmpty())
            <form method="POST" action="{{ route('order.pay', ['code' => $order->code, 't' => $order->download_token]) }}" class="mt-6 flex flex-wrap items-center justify-center gap-3 text-sm">
                @csrf
                <span class="text-slate-500">{{ $order->status === 'cancelled' ? 'Ingin membayar lagi?' : 'Ganti metode:' }}</span>
                @foreach($others as $key => $label)
                    <button name="payment_method" value="{{ $key }}" class="btn border border-slate-200 py-2 dark:border-slate-700">{{ $key === 'midtrans' ? 'Bayar online (Midtrans)' : 'Transfer manual' }}</button>
                @endforeach
            </form>
        @endif
        @auth('customer')<p class="mt-6 text-center text-sm"><a href="{{ route('customer.account') }}" class="text-brand-600 hover:underline">← Semua pesanan di Akun saya</a></p>@endauth
    </section>
@endsection

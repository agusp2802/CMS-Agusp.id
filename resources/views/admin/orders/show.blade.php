@extends('admin.layout', ['title' => 'Pesanan '.$order->code])

@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <div class="card divide-y divide-slate-100 dark:divide-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                <div><p class="font-mono text-sm text-slate-500">{{ $order->code }}</p><p class="text-2xl font-extrabold">{{ \App\Models\Product::rupiah($order->amount) }}</p></div>
                @include('admin.partials.order-status', ['status' => $order->status])
            </div>
            <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Produk</dt><dd class="font-semibold">{{ $order->product?->name }}</dd></div>
                <div><dt class="text-slate-500">Dibuat</dt><dd>{{ $order->created_at->translatedFormat('d F Y, H:i') }}</dd></div>
                <div><dt class="text-slate-500">Pembeli</dt><dd class="font-semibold">{{ $order->buyer_name }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd><a href="mailto:{{ $order->buyer_email }}" class="text-brand-600">{{ $order->buyer_email }}</a></dd></div>
                <div><dt class="text-slate-500">WhatsApp</dt><dd>@if($order->buyer_phone)<a href="https://wa.me/{{ preg_replace('/\D/', '', preg_replace('/^0/', '62', $order->buyer_phone)) }}" target="_blank" class="text-brand-600">{{ $order->buyer_phone }}</a>@else — @endif</dd></div>
                <div><dt class="text-slate-500">Dibayar</dt><dd>{{ $order->paid_at?->translatedFormat('d F Y, H:i') ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Jumlah unduhan</dt><dd>{{ $order->download_count }}×</dd></div>
                <div><dt class="text-slate-500">Metode</dt><dd>{{ $order->method_label }}</dd></div>
                @if($order->customer)<div><dt class="text-slate-500">Akun pelanggan</dt><dd><a href="{{ route('admin.customers.show', $order->customer) }}" class="text-brand-600">{{ $order->customer->name }}</a></dd></div>@endif
                @if($order->gateway_ref)
                    <div><dt class="text-slate-500">Ref. Midtrans</dt><dd class="font-mono text-xs">{{ $order->gateway_ref }}</dd></div>
                    <div><dt class="text-slate-500">Status Midtrans</dt><dd>{{ $order->gateway_status ?: '-' }}@if($order->gateway_payload['payment_type'] ?? null) · {{ str_replace('_', ' ', $order->gateway_payload['payment_type']) }}@endif</dd></div>
                @endif
            </dl>
        </div>

        <div class="card p-5">
            <p class="font-bold">Bukti pembayaran</p>
            @if($order->payment_proof)
                @if(\Illuminate\Support\Str::endsWith($order->payment_proof, '.pdf'))
                    <a href="{{ route('admin.orders.proof', $order) }}" target="_blank" class="btn mt-3 border border-slate-200">Buka PDF bukti ↗</a>
                @else
                    <a href="{{ route('admin.orders.proof', $order) }}" target="_blank"><img src="{{ route('admin.orders.proof', $order) }}" class="mt-3 max-h-[480px] rounded-xl border border-slate-200 dark:border-slate-800" alt="Bukti pembayaran"></a>
                @endif
            @else
                <p class="mt-2 text-sm text-slate-500">Pembeli belum mengunggah bukti.</p>
            @endif
        </div>
    </div>

    <aside class="space-y-5">
        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card space-y-4 p-5">
            @csrf @method('PATCH')
            <p class="font-bold">Ubah status</p>
            @if(! $order->is_paid && $order->status !== 'cancelled')
                <button name="status" value="paid" class="btn w-full bg-emerald-600 py-3 text-white hover:bg-emerald-700">✓ Tandai lunas & buka akses unduhan</button>
            @endif
            <select name="status" class="input">
                @foreach(\App\Models\Order::STATUSES as $k => $l)<option value="{{ $k }}" @selected($order->status === $k)>{{ $l }}</option>@endforeach
            </select>
            <textarea name="admin_note" rows="3" placeholder="Catatan internal (opsional)" class="input">{{ $order->admin_note }}</textarea>
            <button class="btn-primary w-full">Simpan</button>
        </form>
        <div class="card space-y-3 p-5 text-sm">
            <p class="font-bold">Tautan pembeli</p>
            <p class="text-slate-500">Kirim ke pembeli bila mereka kehilangan halaman pesanannya.</p>
            <input readonly value="{{ route('order.show', ['code' => $order->code, 't' => $order->download_token]) }}" class="input font-mono text-xs" onclick="this.select()">
            <a href="{{ route('order.show', ['code' => $order->code, 't' => $order->download_token]) }}" target="_blank" class="text-brand-600">Buka halaman pesanan ↗</a>
        </div>
    </aside>
</div>
@endsection

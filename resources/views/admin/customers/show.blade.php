@extends('admin.layout', ['title' => 'Pelanggan: '.$customer->name])

@section('content')
<div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
    <div class="card h-fit space-y-3 p-5 text-sm">
        <h2 class="text-lg font-bold">{{ $customer->name }}</h2>
        <p><a href="mailto:{{ $customer->email }}" class="text-brand-600">{{ $customer->email }}</a></p>
        @if($customer->phone)<p class="text-slate-500">{{ $customer->phone }}</p>@endif
        <p class="text-slate-500">Terdaftar {{ $customer->created_at->translatedFormat('d M Y H:i') }}<br>Terakhir masuk {{ $customer->last_login_at?->diffForHumans() ?? '-' }}</p>
        <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" onsubmit="return confirm(@js($customer->is_active ? 'Blokir pelanggan ini? Ia tidak bisa masuk lagi, tapi pesanannya tetap tersimpan.' : 'Aktifkan kembali pelanggan ini?'))">
            @csrf @method('PATCH')
            <button class="btn w-full {{ $customer->is_active ? 'border border-rose-200 text-rose-600' : 'bg-emerald-600 text-white' }}">{{ $customer->is_active ? 'Blokir akun' : 'Aktifkan akun' }}</button>
        </form>
        <a href="{{ route('admin.customers.index') }}" class="block text-center text-slate-500 hover:underline">← Semua pelanggan</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($orders as $o)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs"><a href="{{ route('admin.orders.show', $o) }}" class="text-brand-600">{{ $o->code }}</a></td>
                        <td class="px-4 py-3">{{ $o->product->name }}</td>
                        <td class="px-4 py-3">{{ \App\Models\Product::rupiah($o->amount) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $o->method_label }}</td>
                        <td class="px-4 py-3">@include('admin.partials.order-status', ['status' => $o->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

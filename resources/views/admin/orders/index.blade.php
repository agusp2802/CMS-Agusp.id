@extends('admin.layout', ['title' => 'Pesanan'])

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5"><p class="text-sm text-slate-500">Pendapatan bulan ini</p><p class="mt-2 text-2xl font-extrabold">Rp{{ number_format($revenueMonth, 0, ',', '.') }}</p></div>
        <div class="card p-5"><p class="text-sm text-slate-500">Total pendapatan</p><p class="mt-2 text-2xl font-extrabold">Rp{{ number_format($revenue, 0, ',', '.') }}</p></div>
        <a href="{{ route('admin.orders.index', ['status' => 'awaiting_review']) }}" class="card card-hover p-5"><p class="text-sm text-slate-500">Perlu diverifikasi</p><p class="mt-2 text-2xl font-extrabold text-amber-600">{{ $counts['awaiting_review'] ?? 0 }}</p></a>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-900">
            @foreach(['' => 'Semua'] + \App\Models\Order::STATUSES as $k => $l)
                <a href="{{ route('admin.orders.index', array_filter(['status' => $k])) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ (string) $status === (string) $k ? 'bg-white shadow-sm dark:bg-slate-800' : 'text-slate-500' }}">{{ $l }} <span class="text-slate-400">{{ $k === '' ? $counts->sum() : ($counts[$k] ?? 0) }}</span></a>
            @endforeach
        </div>
        <form><input name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, email…" class="input w-64"></form>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800">
                <tr><th class="px-5 py-3">Kode</th><th class="px-3 py-3">Pembeli</th><th class="px-3 py-3">Produk</th><th class="px-3 py-3 text-right">Jumlah</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Tanggal</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($orders as $o)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="px-5 py-3 font-mono text-xs">{{ $o->code }}</td>
                        <td class="px-3 py-3"><p class="font-medium">{{ $o->buyer_name }}</p><p class="text-xs text-slate-500">{{ $o->buyer_email }}</p></td>
                        <td class="px-3 py-3">{{ $o->product?->name }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right font-semibold">{{ \App\Models\Product::rupiah($o->amount) }}</td>
                        <td class="px-3 py-3">@include('admin.partials.order-status', ['status' => $o->status])</td>
                        <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ $o->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-600">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
@endsection

@extends('admin.layout', ['title' => 'Produk Digital'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Kelola produk yang kamu jual: template, e-book, source code, dan lainnya.</p>
        <div class="flex gap-2">
            <a href="{{ route('store.index') }}" target="_blank" class="btn border border-slate-200 dark:border-slate-700">Lihat toko ↗</a>
            <a href="{{ route('admin.products.create') }}" class="btn-primary">+ Produk baru</a>
        </div>
    </div>

    @if($products->isEmpty())
        <div class="card mt-6 p-12 text-center">
            <div class="text-5xl">📦</div>
            <h2 class="mt-4 text-lg font-bold">Belum ada produk</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">Tambahkan produk digital pertamamu. Unggah filenya, atur harga, lalu terbitkan. Pembeli akan mendapat tautan unduhan pribadi setelah pembayaran kamu verifikasi.</p>
            <a href="{{ route('admin.products.create') }}" class="btn-primary mt-6">+ Tambah produk pertama</a>
        </div>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800">
                    <tr><th class="px-5 py-3">Produk</th><th class="px-3 py-3">Harga</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Terjual</th><th class="px-3 py-3 text-right">Pendapatan</th><th class="px-3 py-3">File</th><th class="px-5 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($products as $p)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    @if($p->cover_url)<img src="{{ $p->cover_url }}" class="h-11 w-14 rounded-lg object-cover" alt="">@else<span class="grid h-11 w-14 place-items-center rounded-lg bg-gradient-to-br from-brand-500 to-fuchsia-500 font-bold text-white">{{ mb_substr($p->name, 0, 1) }}</span>@endif
                                    <div><a href="{{ route('admin.products.edit', $p) }}" class="font-semibold hover:text-brand-600">{{ $p->name }}</a> @if($p->is_featured)<span title="Unggulan">⭐</span>@endif<p class="text-xs text-slate-500">{{ $p->type_label }}</p></div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <b>{{ \App\Models\Product::rupiah($p->final_price) }}</b>
                                @if($p->discount_percent)<span class="block text-xs text-slate-400 line-through">{{ \App\Models\Product::rupiah($p->price) }}</span>@endif
                            </td>
                            <td class="px-3 py-3">@include('admin.partials.status', ['status' => $p->status])</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $p->paid_orders_count }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">Rp{{ number_format((int) $p->revenue, 0, ',', '.') }}</td>
                            <td class="px-3 py-3">@if($p->has_deliverable)<span class="pill bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">Siap</span>@else<span class="pill bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400">Belum ada</span>@endif</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if($p->status === 'published')<a href="{{ route('store.show', $p) }}" target="_blank" class="mr-3 text-slate-500">Lihat</a>@endif
                                <a href="{{ route('admin.products.edit', $p) }}" class="font-semibold text-brand-600">Sunting</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

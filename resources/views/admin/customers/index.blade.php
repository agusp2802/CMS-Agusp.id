@extends('admin.layout', ['title' => 'Pelanggan'])

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h2 class="text-lg font-bold">Pelanggan <span class="text-sm font-normal text-slate-500">({{ $total }} akun)</span></h2><p class="text-sm text-slate-500">Akun pembeli yang mendaftar lewat halaman /daftar. Terpisah dari akun admin.</p></div>
        <form class="flex gap-2"><input name="q" value="{{ $q }}" placeholder="Cari nama / email" class="input w-64"><button class="btn border border-slate-200 dark:border-slate-700">Cari</button></form>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Belanja</th><th class="px-4 py-3">Terdaftar</th><th class="px-4 py-3">Status</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($customers as $c)
                    <tr>
                        <td class="px-4 py-3 font-semibold"><a href="{{ route('admin.customers.show', $c) }}" class="hover:text-brand-600">{{ $c->name }}</a></td>
                        <td class="px-4 py-3 text-slate-500">{{ $c->email }}</td>
                        <td class="px-4 py-3">{{ $c->paid_orders_count }} lunas / {{ $c->orders_count }}</td>
                        <td class="px-4 py-3">{{ \App\Models\Product::rupiah((int) $c->revenue) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $c->created_at->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3"><span class="pill {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $c->is_active ? 'Aktif' : 'Diblokir' }}</span></td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('admin.customers.show', $c) }}" class="text-brand-600 hover:underline">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
@endsection

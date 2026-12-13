@extends('layouts.app', ['title' => 'Akun saya'])
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <section class="container-x max-w-5xl pt-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Akun saya</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold text-slate-900 sm:text-4xl dark:text-white">Halo, {{ $customer->name }} 👋</h1>
            </div>
            <form method="POST" action="{{ route('customer.logout') }}">@csrf<button class="btn border border-slate-200 dark:border-slate-700">Keluar</button></form>
        </div>
        @if(session('status'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">{{ session('status') }}</div>@endif

        <div class="mt-10 grid gap-8 lg:grid-cols-[1fr_20rem]">
            <div>
                <h2 class="font-bold text-slate-900 dark:text-white">Pesanan & unduhan</h2>
                @forelse($orders as $order)
                    @php($p = $order->product)
                    <div class="card mt-4 flex flex-wrap items-center gap-4 p-5">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent font-bold text-white">{{ mb_substr($p->name, 0, 1) }}</div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-slate-900 dark:text-white">{{ $p->name }}</p>
                            <p class="text-xs text-slate-500"><span class="font-mono">{{ $order->code }}</span> · {{ $order->created_at->translatedFormat('d M Y') }} · {{ \App\Models\Product::rupiah($order->amount) }} · {{ $order->method_label }}</p>
                        </div>
                        @include('admin.partials.order-status', ['status' => $order->status])
                        @if($order->is_paid)
                            <a href="{{ route('order.download', $order->download_token) }}" class="btn-primary py-2">⬇ Unduh</a>
                        @else
                            <a href="{{ route('order.show', ['code' => $order->code, 't' => $order->download_token]) }}" class="btn border border-slate-200 py-2 dark:border-slate-700">{{ $order->status === 'cancelled' ? 'Lihat' : 'Bayar' }}</a>
                        @endif
                    </div>
                @empty
                    <div class="card mt-4 p-10 text-center">
                        <p class="text-slate-500">Belum ada pesanan.</p>
                        <a href="{{ route('store.index') }}" class="btn-primary mt-4">Lihat produk</a>
                    </div>
                @endforelse
                <div class="mt-6">{{ $orders->links() }}</div>
            </div>

            <form method="POST" action="{{ route('customer.profile') }}" id="profil" class="card h-fit space-y-3 p-5">
                @csrf @method('PUT')
                <h2 class="font-bold">Profil</h2>
                <input name="name" value="{{ old('name', $customer->name) }}" required maxlength="100" class="input" placeholder="Nama">
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" required class="input" placeholder="Email">
                <input name="phone" value="{{ old('phone', $customer->phone) }}" class="input" placeholder="No. WhatsApp">
                <p class="pt-2 text-xs font-semibold text-slate-500">Ganti kata sandi / email</p>
                <input type="password" name="current_password" class="input" placeholder="Kata sandi saat ini" autocomplete="current-password">
                <input type="password" name="password" class="input" placeholder="Kata sandi baru" autocomplete="new-password">
                <input type="password" name="password_confirmation" class="input" placeholder="Ulangi kata sandi baru" autocomplete="new-password">
                @if($errors->any())<p class="text-xs text-rose-600">{{ $errors->first() }}</p>@endif
                <button class="btn-primary w-full">Simpan</button>
            </form>
        </div>
    </section>
@endsection

@extends('layouts.app', ['title' => 'Daftar'])
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    @component('customer._shell', ['heading' => 'Buat akun', 'sub' => 'Satu akun untuk semua pembelian. Produkmu tersimpan di “Akun saya” dan bisa diunduh kapan saja.'])
        <form method="POST" action="{{ route('customer.register') }}" class="space-y-4">
            @csrf
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            <label class="block text-sm font-medium">Nama lengkap<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" class="input mt-1.5"></label>
            @error('name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium">Email<input type="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" class="input mt-1.5"></label>
            @error('email')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium">No. WhatsApp <span class="font-normal text-slate-400">(opsional)</span><input name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="08xxxxxxxxxx" class="input mt-1.5"></label>
            @error('phone')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium">Kata sandi<input type="password" name="password" required autocomplete="new-password" class="input mt-1.5"></label>
                <label class="block text-sm font-medium">Ulangi sandi<input type="password" name="password_confirmation" required autocomplete="new-password" class="input mt-1.5"></label>
            </div>
            <p class="text-xs text-slate-500">Minimal 8 karakter, berisi huruf dan angka.</p>
            @error('password')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <button class="btn-primary w-full py-3">Daftar & lanjutkan</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">Sudah punya akun? <a href="{{ route('customer.login') }}" class="font-semibold text-brand-600 hover:underline">Masuk</a></p>
    @endcomponent
@endsection

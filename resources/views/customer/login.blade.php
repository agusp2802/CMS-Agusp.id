@extends('layouts.app', ['title' => 'Masuk'])
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    @component('customer._shell', ['heading' => 'Masuk ke akunmu', 'sub' => 'Masuk untuk membeli produk dan mengunduh pesananmu.'])
        <form method="POST" action="{{ route('customer.login') }}" class="space-y-4">
            @csrf
            <label class="block text-sm font-medium">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input mt-1.5"></label>
            @error('email')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium">Kata sandi<input type="password" name="password" required autocomplete="current-password" class="input mt-1.5"></label>
            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="btn-primary w-full py-3">Masuk</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">Belum punya akun? <a href="{{ route('customer.register') }}" class="font-semibold text-brand-600 hover:underline">Daftar gratis</a></p>
    @endcomponent
@endsection

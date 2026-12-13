@extends('admin.layout', ['title' => 'Profil'])

@section('content')
<form method="POST" action="{{ route('admin.profile.update') }}" class="card max-w-xl space-y-4 p-6">
    @csrf @method('PUT')
    <label class="block text-sm font-medium">Nama<input name="name" value="{{ old('name', $user->name) }}" class="input mt-1.5" required></label>
    <label class="block text-sm font-medium">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" class="input mt-1.5" required></label>
    <hr class="border-slate-200 dark:border-slate-800">
    <p class="text-sm font-semibold">Ganti kata sandi <span class="font-normal text-slate-500">(opsional)</span></p>
    <input type="password" name="current_password" placeholder="Kata sandi sekarang" class="input" autocomplete="current-password">
    <input type="password" name="password" placeholder="Kata sandi baru (min. 8 karakter)" class="input" autocomplete="new-password">
    <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru" class="input" autocomplete="new-password">
    <button class="btn-primary">Simpan profil</button>
</form>
@endsection

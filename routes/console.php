<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:password {email} {password}', function (string $email, string $password) {
    $user = \App\Models\User::where('email', $email)->first();
    if (! $user) {
        $this->error('User tidak ditemukan.');

        return 1;
    }
    $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password), 'is_active' => 1])->save();
    $this->info("Kata sandi {$email} berhasil diganti.");
})->purpose('Ganti kata sandi akun admin');

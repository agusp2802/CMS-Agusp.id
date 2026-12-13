<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Admin agusp.id</title>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|fraunces:600&display=swap" rel="stylesheet">
    <script>if (localStorage.theme === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');</script>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center p-4 font-sans">
    <div class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute left-1/2 top-0 h-[420px] w-[800px] -translate-x-1/2 rounded-full bg-gradient-to-r from-brand-500/25 via-violet-500/20 to-fuchsia-500/25 blur-3xl"></div>
    </div>
    <div class="w-full max-w-sm">
        <div class="text-center">
            <span class="inline-grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 via-violet-500 to-fuchsia-500 text-xl font-extrabold text-white shadow-xl shadow-brand-500/30">ap</span>
            <h1 class="mt-5 font-serif text-3xl font-semibold text-slate-900 dark:text-white">Selamat datang</h1>
            <p class="mt-2 text-sm text-slate-500">Masuk untuk mengelola agusp.id</p>
        </div>
        <form method="POST" action="{{ route('admin.login') }}" class="card mt-8 space-y-4 p-6 shadow-xl">
            @csrf
            @error('email')<div class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-300">{{ $message }}</div>@enderror
            <div><label class="mb-1.5 block text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email') }}" class="input" required autofocus></div>
            <div><label class="mb-1.5 block text-sm font-medium">Kata sandi</label><input type="password" name="password" class="input" required></div>
            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400"><input type="checkbox" name="remember" class="rounded"> Ingat saya</label>
            <button class="btn-primary w-full">Masuk</button>
        </form>
        <p class="mt-6 text-center text-sm"><a href="{{ route('home') }}" class="text-slate-500 hover:text-brand-600">← Kembali ke situs</a></p>
    </div>
</body>
</html>

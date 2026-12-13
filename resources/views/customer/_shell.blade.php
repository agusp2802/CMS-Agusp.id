{{-- Bingkai halaman masuk/daftar pembeli --}}
<section class="container-x grid min-h-[70vh] place-items-center py-12">
    <div class="w-full max-w-md">
        <div class="text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-accent text-lg font-extrabold text-white shadow-lg shadow-brand-500/30">{{ mb_strtolower(mb_substr($site->site_name, 0, 2)) }}</span>
            <h1 class="mt-5 font-serif text-3xl font-bold text-slate-900 dark:text-white">{{ $heading }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $sub }}</p>
        </div>
        <div class="card mt-8 p-6 sm:p-8">{{ $slot }}</div>
    </div>
</section>

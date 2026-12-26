@extends('layouts.app', ['title' => 'Kontak', 'description' => 'Hubungi '.$site->site_name.' untuk pertanyaan, saran topik artikel, atau ajakan kolaborasi seputar teknologi dan produk digital.'])

@section('content')
    <section class="container-x max-w-3xl pt-14 text-center sm:pt-20">
        <h1 class="font-serif text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">Mari ngobrol 👋</h1>
        <p class="mx-auto mt-4 max-w-xl text-slate-600 dark:text-slate-400">Punya pertanyaan, saran topik, atau ingin berkolaborasi? Kirim email, saya usahakan membalas secepatnya.</p>
        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            @if($site->contact_email)
                <a href="mailto:{{ $site->contact_email }}" class="card card-hover p-6 text-left"><p class="text-xs font-bold uppercase tracking-widest text-brand-600">Email</p><p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $site->contact_email }}</p></a>
            @endif
            @if($site->contact_phone)
                <div class="card p-6 text-left"><p class="text-xs font-bold uppercase tracking-widest text-brand-600">Telepon</p><p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $site->contact_phone }}</p></div>
            @endif
            @if($site->contact_address)
                <div class="card p-6 text-left sm:col-span-2"><p class="text-xs font-bold uppercase tracking-widest text-brand-600">Alamat</p><p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $site->contact_address }}</p></div>
            @endif
        </div>
    </section>
@endsection

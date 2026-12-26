@extends('layouts.app')

@section('content')
    @php($accent = $accent ?? '#4f46e5')
    <section class="relative overflow-hidden border-b border-slate-200 dark:border-slate-800">
        <div class="absolute inset-0 -z-10 opacity-15" style="background: radial-gradient(60% 120% at 50% 0%, {{ $accent }}, transparent)"></div>
        <div class="container-x py-14 sm:py-20">
            <p class="text-xs font-bold uppercase tracking-widest" style="color: {{ $accent }}">{{ $eyebrow ?? 'Blog' }}</p>
            <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">{{ $title }}</h1>
            <p class="mt-4 max-w-2xl text-slate-600 dark:text-slate-400">{{ $subtitle }}</p>
            @isset($query)
                <form action="{{ route('search') }}" class="mt-6 flex max-w-lg gap-2">
                    <input name="q" value="{{ $query }}" placeholder="Kata kunci…" class="input" autofocus>
                    <button class="btn-primary">Cari</button>
                </form>
            @endisset
        </div>
    </section>

    <section class="container-x mt-12">
        @if($articles->count())
            <h2 class="sr-only">Daftar artikel</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($articles as $article)
                    @include('partials.card', ['article' => $article])
                @endforeach
            </div>
            <div class="mt-12">{{ $articles->links() }}</div>
        @else
            <div class="card mx-auto max-w-lg p-12 text-center">
                <div class="text-5xl">🔍</div>
                <h2 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">Belum ada artikel</h2>
                <p class="mt-2 text-sm text-slate-500">{{ $site->search_empty_state ?: 'Coba kata kunci lain atau jelajahi kategori di bawah.' }}</p>
                <a href="{{ route('articles.index') }}" class="btn-primary mt-6">Lihat semua artikel</a>
            </div>
        @endif
    </section>
@endsection

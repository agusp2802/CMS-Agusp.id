@extends('layouts.app', ['title' => $page->meta_title ?: $page->title, 'description' => $page->meta_description ?: \App\Support\Seo::excerpt($page->body), 'canonical' => $page->canonical_url, 'noindex' => (bool) $page->seo_noindex])

@section('content')
    <section class="container-x max-w-3xl pt-14 sm:pt-20">
        <h1 class="font-serif text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">{{ $page->title }}</h1>
        <div class="mt-4 h-1 w-16 rounded-full bg-gradient-to-r from-brand-500 to-accent"></div>
        <div class="prose-blog mt-10">{!! \App\Support\Html::clean($page->body) !!}</div>
    </section>
@endsection

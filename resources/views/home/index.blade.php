@extends('layouts.app')

@section('content')
    <h1 class="sr-only">{{ $site->site_name }} — {{ $site->site_tagline }}</h1>
    <div class="{{ $theme->get('layout') === 'business' ? 'space-y-24 sm:space-y-28' : 'space-y-20' }} pb-4 pt-8 sm:pt-10">
        @foreach($theme->sections() as $section)
            @include('home.sections.'.$section)
        @endforeach
    </div>
@endsection

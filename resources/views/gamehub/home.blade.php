<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{{ $hub['title'] }}</title>
<meta name="description" content="{{ $hub['description'] }}">
<link rel="canonical" href="{{ \App\Support\Gamehub::url() }}">
<meta name="theme-color" content="{{ $hub['color_header'] }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:url" content="{{ \App\Support\Gamehub::url() }}">
<meta property="og:title" content="{{ $hub['title'] }}">
<meta property="og:description" content="{{ $hub['description'] }}">
<meta property="og:image" content="{{ \App\Support\Gamehub::url('gambar/og.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/png" href="/gambar/ikon.png">
<link rel="apple-touch-icon" href="/gambar/ikon.png">
<link rel="preload" href="/font/bowlby-one-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/gaya.css">
</head>
<body style="background:{{ $hub['color_header'] }}">
<header class="tepi" style="background:{{ $hub['color_header'] }};color:{{ \App\Support\Gamehub::textOn($hub['color_header']) }}"><div class="isi">
  <a href="/"><b>{{ $hub['brand'] }}</b></a>
  <nav aria-label="Situs"><a href="{{ config('app.url') }}">Blog</a></nav>
</div></header>
<main>
@foreach($games as $game)
<section class="game tepi" id="{{ $game->slug }}" style="{{ $game->style }}"><div class="isi">
  <div class="kepala">
    <{{ $loop->first ? 'h1' : 'h2' }}>@if($game->logo)<img src="/{{ $game->logo }}" alt="{{ $game->name }}">@else<span class="nama">{{ $game->name }}</span>@endif</{{ $loop->first ? 'h1' : 'h2' }}>
    <p>{{ $game->description }}</p>
    <a class="main" href="/{{ $game->slug }}/"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 1.500v17L18 10z"/></svg>{{ $game->button }}</a>
  </div>
  @if($game->clips)
  <ul class="deret">
    @foreach($game->clips as $clip)
    <li><a href="/{{ $game->slug }}/" aria-label="Main {{ $game->name }}: {{ $clip['title'] }}"><video src="/{{ $clip['video'] }}" @if($clip['poster']) poster="/{{ $clip['poster'] }}" @endif width="576" height="720" muted loop playsinline preload="{{ $clip['poster'] ? 'none' : 'metadata' }}"></video><span>{{ $clip['title'] }}</span></a></li>
    @endforeach
  </ul>
  @endif
</div></section>
@endforeach
</main>
<footer class="tepi" style="background:{{ $hub['color_footer'] }};color:{{ \App\Support\Gamehub::textOn($hub['color_footer']) }}"><div class="isi">
  <p>{{ $hub['footer'] }}</p>
  <p><a href="{{ config('app.url') }}">agusp.id</a></p>
</div></footer>
<script src="/klip.js" defer></script>
<script src="/hitung.js" defer></script>
</body>
</html>

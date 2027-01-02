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
<div class="pembuka" style="--latar:{{ $hub['color_header'] }};--tulisan:{{ \App\Support\Gamehub::textOn($hub['color_header']) }}">
<header class="tepi"><div class="isi">
  <a href="/"><b>{{ $hub['brand'] }}</b></a>
  <nav aria-label="Situs"><a href="{{ config('app.url') }}">Blog</a></nav>
</div></header>
<div class="sapa tepi">
  <h1>{{ $hub['hero_title'] }}</h1>
  @if($hub['hero_text'])<p>{{ $hub['hero_text'] }}</p>@endif
</div>
<div class="panggung {{ $hub['hero_video_on'] ? 'berlayar' : '' }}">
  @include('gamehub.kampung')
  @if($hub['hero_video_on'])
  <div class="layar">
    <video src="/{{ $hub['hero_video'] ?: 'klip/cuplikan.mp4' }}" @unless($hub['hero_video']) poster="/klip/cuplikan.webp" @endunless width="1280" height="720" muted loop playsinline preload="{{ $hub['hero_video'] ? 'metadata' : 'none' }}" aria-label="Cuplikan permainan"></video>
    <button type="button" data-suara aria-pressed="false" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l6 5V4L7 9z"/><path class="bunyi" d="M16 8.500a5 5 0 0 1 0 7M18.500 6a8.500 8.500 0 0 1 0 12"/><path class="bisu" d="M16.500 9.500l5 5M21.500 9.500l-5 5"/></svg><span>Nyalakan suara</span></button>
  </div>
  @endif
  @if($hub['hero_image'] && ! $hub['hero_video_on'])
  <img class="sendiri" src="/{{ $hub['hero_image'] }}" alt="">
  @elseif(! $hub['hero_image'])
  <img class="becak" src="/gambar/pembuka-becak.webp" width="793" height="800" alt="">
  <img class="gerobak" src="/gambar/pembuka-gerobak.webp" width="1252" height="800" alt="">
  @endif
</div>
<div class="jalan tepi">
  @if($games->isNotEmpty())<a class="main" href="#game">{{ $hub['hero_button'] }}<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M1.500 5h17L10 18z"/></svg></a>@endif
  @if($points = array_filter($hub['hero_points'] ?? [], 'filled'))<ul>@foreach($points as $point)<li>{{ $point }}</li>@endforeach</ul>@endif
</div>
</div>
<main id="game">
@foreach($games as $game)
<section class="game tepi" id="{{ $game->slug }}" style="{{ $game->style }}"><div class="isi">
  <div class="kepala">
    <h2>@if($game->logo)<img src="/{{ $game->logo }}" alt="{{ $game->name }}">@else<span class="nama">{{ $game->name }}</span>@endif</h2>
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

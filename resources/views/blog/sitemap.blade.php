{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('articles.index') }}</loc></url>
@foreach($categories as $c)
    <url><loc>{{ route('category.show', $c) }}</loc></url>
@endforeach
@foreach($articles as $a)
    <url><loc>{{ route('article.show', $a->slug) }}</loc><lastmod>{{ $a->updated_at?->toAtomString() }}</lastmod></url>
@endforeach
</urlset>

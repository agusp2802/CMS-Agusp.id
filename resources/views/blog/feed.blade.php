{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>{{ $site->site_name }}</title>
    <link>{{ route('home') }}</link>
    <description>{{ $site->site_description ?: $site->site_name }}</description>
    <language>id</language>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
@foreach($articles as $a)
    <item>
        <title>{{ $a->title }}</title>
        <link>{{ route('article.show', $a->slug) }}</link>
        <guid isPermaLink="true">{{ route('article.show', $a->slug) }}</guid>
        <pubDate>{{ $a->published_at->toRssString() }}</pubDate>
@if($a->category)
        <category>{{ $a->category->name }}</category>
@endif
        <description>{{ $a->summary }}</description>
    </item>
@endforeach
</channel>
</rss>

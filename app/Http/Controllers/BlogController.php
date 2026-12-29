<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tag;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    private function baseQuery()
    {
        return Article::published()->with(['category', 'author'])->latest('published_at');
    }

    public function home()
    {
        $theme = \App\Support\Theme::current();
        // Artikel 1-3 hanya "dipakai" bila seksi Unggulan tampil; kalau tidak, Artikel Terbaru mulai dari yang paling baru.
        $skip = $theme->has('featured') ? 3 : 0;
        $articles = $this->baseQuery()->take(($theme->get('layout') === 'minimal' ? 6 : 10) + $skip)->get();

        return view('home.index', [
            'products' => Product::published()->orderByDesc('is_featured')->orderBy('sort_order')->latest()->take(4)->get(),
            'featured' => $articles->first(),
            'highlights' => $articles->slice(1, 2),
            'latest' => $articles->slice($skip)->values(),
            'popular' => Article::published()->with('category')->orderByDesc('views')->take(5)->get(),
            'categories' => Category::withCount(['articles' => fn ($q) => $q->published()])->orderBy('name')->get(),
            'stats' => $theme->get('layout') === 'business' ? [
                'articles' => Article::published()->count(),
                'views' => (int) Article::published()->sum('views'),
                'categories' => Category::count(),
                'products' => Product::published()->count(),
                'comments' => \App\Models\Comment::where('is_approved', true)->count(),
            ] : [],
            'ad' => Ad::where('is_active', true)->where('placement', 'home_after_content')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->orderBy('sort_order')->first(),
        ]);
    }

    public function index()
    {
        return view('blog.list', [
            'title' => 'Semua Artikel',
            'subtitle' => 'Kumpulan tulisan terbaru seputar teknologi, gadget, keuangan, dan karier.',
            'description' => 'Semua artikel agusp.id: panduan teknologi, ulasan gadget, tips keuangan pribadi, karier, dan tutorial membuat web dalam bahasa Indonesia.',
            'articles' => $this->paginated($this->baseQuery()),
        ]);
    }

    /** Halaman di luar jangkauan (mis. ?page=99) dijawab 404, bukan daftar kosong berstatus 200. */
    private function paginated($query)
    {
        $articles = $query->paginate(9)->withQueryString();
        abort_if($articles->currentPage() > 1 && $articles->isEmpty(), 404);

        return $articles;
    }

    public function category(Category $category)
    {
        $articles = $this->paginated($this->baseQuery()->where('category_id', $category->id));

        return view('blog.list', [
            'title' => $category->name,
            'subtitle' => $category->description ?: "Artikel pilihan dalam kategori {$category->name}.",
            'seoTitle' => 'Artikel '.$category->name,
            'description' => trim(($category->description ?: '').' Baca '.$articles->total().' artikel kategori '.$category->name.' di agusp.id.'),
            'noindex' => $articles->total() === 0,
            'accent' => $category->accent,
            'eyebrow' => 'Kategori',
            'articles' => $articles,
        ]);
    }

    public function tag(Tag $tag)
    {
        $articles = $this->paginated($this->baseQuery()->whereHas('tags', fn ($q) => $q->whereKey($tag->id)));

        return view('blog.list', [
            'title' => '#'.$tag->name,
            'subtitle' => "Artikel dengan tag {$tag->name}.",
            'seoTitle' => 'Artikel tentang '.$tag->name,
            'description' => "Kumpulan {$articles->total()} artikel dengan tag {$tag->name} di agusp.id.",
            // Tag berisi satu artikel hanya menduplikasi artikelnya, jadi tidak perlu diindeks.
            'noindex' => $articles->total() < 2,
            'eyebrow' => 'Tag',
            'articles' => $articles,
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $articles = $this->baseQuery()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('excerpt', 'like', "%{$q}%")
                ->orWhere('body', 'like', "%{$q}%")))
            ->paginate(9)->withQueryString();

        return view('blog.list', [
            'title' => $q !== '' ? "Hasil pencarian “{$q}”" : 'Cari Artikel',
            'subtitle' => $q !== '' ? "{$articles->total()} artikel ditemukan." : 'Ketik kata kunci untuk mencari.',
            'noindex' => true,
            'eyebrow' => 'Pencarian',
            'articles' => $articles,
            'query' => $q,
        ]);
    }

    public function show(string $slug)
    {
        $article = Article::published()->with(['category', 'author', 'tags'])->where('slug', $slug)->firstOrFail();

        $key = 'viewed_article_'.$article->id;
        if (! session()->has($key)) {
            // Tanpa timestamps: updated_at dipakai sebagai tanggal perubahan di sitemap dan data terstruktur.
            Article::withoutTimestamps(fn () => $article->increment('views'));
            session()->put($key, true);
        }

        $comments = $article->comments()->whereNull('parent_id')->where('is_approved', true)
            ->with('replies')->oldest()->get();

        $related = Article::published()->with('category')
            ->where('id', '!=', $article->id)
            ->where('category_id', $article->category_id)
            ->latest('published_at')->take(3)->get();

        if ($related->count() < 3) {
            $related = $related->merge(Article::published()->with('category')
                ->whereNotIn('id', $related->pluck('id')->push($article->id))
                ->orderByDesc('views')->take(3 - $related->count())->get());
        }

        return view('blog.show', compact('article', 'comments', 'related'));
    }

    public function comment(Request $request, string $slug)
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        if ($request->filled('website')) { // honeypot anti-spam
            return back();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'body' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $article->comments()->create($data + ['is_approved' => false]);

        return redirect()->to(route('article.show', $article->slug).'#komentar')
            ->with('status', 'Terima kasih! Komentar kamu akan tampil setelah dimoderasi.');
    }

    public function page(string $slug)
    {
        if (in_array($slug, ['tentangkami', 'tentang-kami'])) {
            return redirect()->to(url('/tentang'), 301);
        }

        $aliases = ['tentang' => ['tentang', 'tentangkami', 'tentang-kami']];
        $page = Page::where('status', 'published')->whereIn('slug', $aliases[$slug] ?? [$slug])->first();

        if (! $page && in_array($slug, ['kontak', 'privasi'])) {
            return view('blog.page-'.$slug);
        }
        abort_unless($page, 404);

        return view('blog.page', compact('page'));
    }

    public function sitemap()
    {
        $articles = Article::published()->where('seo_noindex', false)->whereNull('canonical_url')
            ->latest('published_at')->get(['slug', 'category_id', 'published_at', 'updated_at']);
        $changed = fn ($items) => $items->map(fn ($a) => $a->updated_at?->max($a->published_at) ?? $a->published_at)->max();

        $urls = collect([[route('home'), $changed($articles)], [route('articles.index'), $changed($articles)]]);

        foreach (Category::orderBy('name')->get() as $category) {
            $items = $articles->where('category_id', $category->id);
            if ($items->isNotEmpty()) {
                $urls->push([route('category.show', $category), $changed($items)]);
            }
        }
        foreach ($articles as $article) {
            $urls->push([route('article.show', $article->slug), $changed(collect([$article]))]);
        }

        if (Setting::current()->store_enabled ?? true) {
            $products = Product::published()->get(['slug', 'updated_at']);
            if ($products->isNotEmpty()) {
                $urls->push([route('store.index'), $products->max('updated_at')]);
            }
            foreach ($products as $product) {
                $urls->push([route('store.show', $product), $product->updated_at]);
            }
        }

        $pages = Page::where('status', 'published')->where('seo_noindex', false)->get(['slug', 'updated_at'])
            ->mapWithKeys(fn ($p) => [in_array($p->slug, ['tentangkami', 'tentang-kami']) ? 'tentang' : $p->slug => $p->updated_at]);
        foreach ($pages->all() + ['kontak' => null, 'privasi' => null] as $slug => $updated) {
            $urls->push([url('/'.$slug), $updated]);
        }

        return response()->view('blog.sitemap', compact('urls'))->header('Content-Type', 'application/xml');
    }

    public function feed()
    {
        return response()->view('blog.feed', ['articles' => $this->baseQuery()->where('seo_noindex', false)->take(20)->get()])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /** Daftar penjual iklan resmi (AdSense). Dibuat dari ID penerbit di Admin → Pengaturan. */
    public function adsTxt()
    {
        $body = \App\Support\Adsense::adsTxt(Setting::current());
        abort_unless($body !== null, 404);

        return response($body)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function robots()
    {
        $path = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        $lines = ['User-agent: *'];
        foreach (['/admin', '/akun', '/pesanan/', '/unduh/'] as $private) {
            $lines[] = 'Disallow: '.$path.$private;
        }

        return response(implode("\n", $lines)."\n\nSitemap: ".route('sitemap')."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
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
            'articles' => $this->baseQuery()->paginate(9),
        ]);
    }

    public function category(Category $category)
    {
        return view('blog.list', [
            'title' => $category->name,
            'subtitle' => $category->description ?: "Artikel pilihan dalam kategori {$category->name}.",
            'accent' => $category->accent,
            'eyebrow' => 'Kategori',
            'articles' => $this->baseQuery()->where('category_id', $category->id)->paginate(9),
        ]);
    }

    public function tag(Tag $tag)
    {
        return view('blog.list', [
            'title' => '#'.$tag->name,
            'subtitle' => "Artikel dengan tag {$tag->name}.",
            'eyebrow' => 'Tag',
            'articles' => $this->baseQuery()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))->paginate(9),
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
            $article->increment('views');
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
        $articles = Article::published()->latest('published_at')->get(['slug', 'updated_at']);
        $categories = Category::all(['slug', 'updated_at']);

        return response()->view('blog.sitemap', compact('articles', 'categories'))
            ->header('Content-Type', 'application/xml');
    }
}

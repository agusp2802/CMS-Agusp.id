<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $articles = Article::with('category')
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->filled('status'), fn ($q) => $request->status === 'trash'
                ? $q->onlyTrashed()
                : $q->where('status', $request->status))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => Category::orderBy('name')->get(),
            'counts' => Article::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')
                ->put('trash', Article::onlyTrashed()->count()),
        ]);
    }

    public function create()
    {
        return $this->form(new Article(['status' => 'draft']));
    }

    public function store(Request $request)
    {
        $article = new Article(['user_id' => $request->user()->id]);
        $this->save($request, $article);
        Audit::log('articles', 'create', 'Membuat artikel: '.$article->title, $article);

        return redirect()->route('admin.articles.edit', $article)->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article)
    {
        return $this->form($article);
    }

    public function update(Request $request, Article $article)
    {
        $this->snapshot($article);
        $this->save($request, $article);
        Audit::log('articles', 'update', 'Memperbarui artikel: '.$article->title, $article);

        return redirect()->route('admin.articles.edit', $article)->with('success', 'Perubahan tersimpan.');
    }

    public function destroy(Article $article)
    {
        $article->delete();
        Audit::log('articles', 'delete', 'Memindahkan ke sampah: '.$article->title, $article);

        return back()->with('success', 'Artikel dipindahkan ke sampah. Bisa dipulihkan dari tab Sampah.');
    }

    public function restore(int $id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $article->restore();
        Audit::log('articles', 'restore', 'Memulihkan artikel: '.$article->title, $article);

        return back()->with('success', 'Artikel dipulihkan.');
    }

    private function form(Article $article)
    {
        $article->loadMissing('tags');

        return view('admin.articles.form', [
            'article' => $article,
            'categories' => Category::orderBy('name')->get(),
            'allTags' => Tag::orderBy('name')->pluck('name'),
            'revisions' => $article->exists
                ? DB::table('article_revisions')->where('article_id', $article->id)->latest('id')->take(5)->get()
                : collect(),
        ]);
    }

    private function save(Request $request, Article $article): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'featured_image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'seo_noindex' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug(($data['slug'] ?? null) ?: $data['title']);
        $base = $slug;
        $i = 2;
        while (Article::withTrashed()->where('slug', $slug)->where('id', '!=', $article->id ?? 0)->exists()) {
            $slug = $base.'-'.$i++;
        }

        if ($request->boolean('remove_image') && $article->featured_image) {
            Storage::disk('public')->delete($article->featured_image);
            $article->fill(['featured_image' => null, 'image_alt' => null, 'image_credit' => null]);
        }
        if ($request->hasFile('featured_image')) {
            if ($article->featured_image) {
                Storage::disk('public')->delete($article->featured_image);
            }
            // Foto pengganti bukan karya pembuat yang lama, jadi kreditnya ikut dihapus.
            $article->fill(['featured_image' => $request->file('featured_image')->store('articles', 'public'), 'image_alt' => null, 'image_credit' => null]);
        }

        $publishedAt = $data['published_at'] ?? null;
        if ($data['status'] === 'published' && ! $publishedAt) {
            $publishedAt = $article->published_at ?? now();
        }

        $article->fill([
            'title' => $data['title'],
            'slug' => $slug,
            'category_id' => $data['category_id'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'status' => $data['status'],
            'workflow_status' => $data['status'] === 'published' ? 'approved' : 'draft',
            'published_at' => $publishedAt,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'seo_noindex' => $request->boolean('seo_noindex'),
        ]);
        $article->views ??= 0;
        $article->save();

        $tagIds = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))->filter()->unique()
            ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        $article->tags()->sync($tagIds);
    }

    private function snapshot(Article $article): void
    {
        try {
            $version = (int) DB::table('article_revisions')->where('article_id', $article->id)->max('version') + 1;
            DB::table('article_revisions')->insert([
                'article_id' => $article->id,
                'created_by' => auth()->id(),
                'version' => $version,
                'event' => 'snapshot',
                'label' => 'Sebelum disunting',
                'snapshot' => json_encode($article->only(['title', 'slug', 'excerpt', 'body', 'status', 'category_id', 'published_at'])),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }
}

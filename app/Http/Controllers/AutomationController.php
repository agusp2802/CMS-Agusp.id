<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use App\Support\Audit;
use App\Support\Cover;
use App\Support\Html;
use App\Support\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * API untuk otomatisasi konten (n8n). Artikel baru selalu masuk sebagai draf;
 * terbit hanya lewat perintah terpisah, dan hanya untuk artikel buatan otomatisasi.
 */
class AutomationController extends Controller
{
    private const SOURCE = 'otomatis';

    /** Bahan untuk memilih topik: kategori yang ada dan judul yang sudah pernah dibuat. */
    public function context()
    {
        return response()->json([
            'kategori' => Category::orderBy('name')->get(['name', 'slug'])
                ->map(fn ($c) => ['nama' => $c->name, 'slug' => $c->slug]),
            // Termasuk draf dan yang ditolak, supaya topik yang sama tidak diajukan lagi.
            'judul' => Article::withTrashed()->latest('id')->take(200)->pluck('title'),
        ]);
    }

    public function index()
    {
        $drafts = Article::where('source', self::SOURCE)->where('status', 'draft')->latest('id')->take(20)->get();

        return response()->json(['draf' => $drafts->map(fn ($a) => $this->present($a))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'exists:categories,slug'],
            'ringkasan' => ['required', 'string', 'max:500'],
            'isi_html' => ['required', 'string', 'min:500', 'max:200000'],
            'tag' => ['nullable', 'array', 'max:10'],
            'tag.*' => ['string', 'max:50'],
            'meta_judul' => ['nullable', 'string', 'max:255'],
            'meta_deskripsi' => ['nullable', 'string', 'max:500'],
            'sampul' => ['nullable', 'array'],
            'sampul.besar' => ['nullable', 'string', 'max:60'],
            'sampul.kecil' => ['nullable', 'string', 'max:150'],
            'foto' => ['nullable', 'array'],
            'foto.url' => ['required_with:foto', 'url:https', 'max:1000'],
            'foto.halaman' => ['required_with:foto', 'url:https', 'max:1000'],
            'foto.pembuat' => ['nullable', 'string', 'max:200'],
            'foto.lisensi' => ['required_with:foto', 'string', 'max:60'],
            'foto.lisensi_url' => ['nullable', 'url:http,https', 'max:500'],
            'foto.asal' => ['required_with:foto', 'string', 'max:60'],
            'foto.alt' => ['nullable', 'string', 'max:250'],
            'sumber' => ['required', 'array', 'min:2', 'max:20'],
            'sumber.*.judul' => ['required', 'string', 'max:300'],
            'sumber.*.url' => ['required', 'url:http,https', 'max:1000'],
        ]);

        $author = User::where('is_active', 1)->where('role', 'admin')->orderBy('id')->firstOrFail();

        $article = DB::transaction(function () use ($data, $author) {
            $article = new Article([
                'user_id' => $author->id,
                'category_id' => Category::where('slug', $data['kategori'])->value('id'),
                'title' => $data['judul'],
                'slug' => $this->uniqueSlug($data['judul']),
                'excerpt' => $data['ringkasan'],
                'body' => Html::clean($data['isi_html']).$this->sourcesHtml($data['sumber']),
                'status' => 'draft',
                'workflow_status' => 'draft',
                'source' => self::SOURCE,
                'meta_title' => $data['meta_judul'] ?? null,
                'meta_description' => $data['meta_deskripsi'] ?? null,
                'seo_noindex' => false,
                'views' => 0,
            ]);
            $article->save();

            $article->tags()->sync(collect($data['tag'] ?? [])
                ->map(fn ($t) => trim($t))->filter(fn ($t) => Str::slug($t) !== '')->unique(fn ($t) => Str::slug($t))
                ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id));

            return $article;
        });
        if (! $this->addPhoto($article, $data['foto'] ?? null)) {
            $this->addCover($article, $data['sampul'] ?? []);
        }
        Audit::log('articles', 'create', 'Draf otomatis: '.$article->title, $article);

        return response()->json($this->present($article), 201);
    }

    public function publish(int $id)
    {
        [$article, $already] = DB::transaction(function () use ($id) {
            $article = $this->find($id);
            if ($article->status === 'published') {
                return [$article, true];
            }
            abort_if($article->status !== 'draft', 409, 'Artikel ini diarsipkan, jadi tidak bisa diterbitkan dari sini.');

            $article->update([
                'status' => 'published',
                'workflow_status' => 'approved',
                'approved_at' => now(),
                'published_at' => now(),
            ]);

            return [$article, false];
        });
        if (! $already) {
            Audit::log('articles', 'publish', 'Menerbitkan lewat otomatisasi: '.$article->title, $article);
        }

        return response()->json($this->present($article) + ['sudah_terbit_sebelumnya' => $already]);
    }

    public function reject(int $id)
    {
        $article = DB::transaction(function () use ($id) {
            $article = $this->find($id);
            abort_if($article->status !== 'draft', 409, 'Artikel ini sudah terbit. Tarik lewat halaman admin bila perlu.');
            $article->delete();

            return $article;
        });
        Audit::log('articles', 'delete', 'Menolak draf otomatis: '.$article->title, $article);

        return response()->json(['id' => $article->id, 'judul' => $article->title]);
    }

    /** Pratinjau draf lewat tautan bertanda tangan (dikirim ke Telegram), tanpa perlu masuk admin. */
    public function preview(int $id)
    {
        $article = Article::with(['category', 'author', 'tags'])->findOrFail($id);
        if ($article->status === 'published') {
            return redirect()->route('article.show', $article->slug);
        }
        // Hanya untuk tampilan, tidak disimpan.
        $article->published_at ??= now();
        $article->seo_noindex = true;

        return response()->view('blog.show', [
            'article' => $article, 'comments' => collect(), 'related' => collect(), 'preview' => true,
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }

    private function find(int $id): Article
    {
        $article = Article::where('source', self::SOURCE)->lockForUpdate()->find($id);
        abort_if(! $article, 404, "Draf otomatis nomor {$id} tidak ditemukan.");

        return $article;
    }

    private function present(Article $article): array
    {
        return [
            'id' => $article->id,
            'judul' => $article->title,
            'ringkasan' => $article->excerpt,
            'kategori' => $article->category?->name,
            'status' => $article->status,
            'jumlah_kata' => str_word_count(strip_tags((string) $article->body)),
            'gambar' => $article->share_image_url,
            'foto' => $article->image_credit,
            'url' => route('article.show', $article->slug),
            'pratinjau' => URL::temporarySignedRoute('article.preview', now()->addDays(30), ['id' => $article->id]),
            'sunting' => route('admin.articles.edit', $article),
        ];
    }

    /** Foto nyata berlisensi bebas. Mengembalikan false kalau tidak ada atau gagal, supaya sampul buatan dipakai. */
    private function addPhoto(Article $article, ?array $photo): bool
    {
        if (! $photo) {
            return false;
        }
        try {
            $path = 'articles/foto-'.$article->id.'-'.Str::lower(Str::random(10)).'.jpg';
            Storage::disk('public')->put($path, Photo::fetch($photo['url']));
            $article->update([
                'featured_image' => $path,
                'image_alt' => $photo['alt'] ?? null,
                'image_credit' => collect($photo)->only(['halaman', 'pembuat', 'lisensi', 'lisensi_url', 'asal'])->all(),
            ]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Sampul dibuat dari teks pendek dan warna kategori. Kalau gagal, draf tetap tersimpan tanpa gambar. */
    private function addCover(Article $article, array $text): void
    {
        try {
            $path = 'articles/sampul-'.$article->id.'-'.Str::lower(Str::random(10)).'.jpg';
            $image = Cover::make(
                ($text['besar'] ?? '') ?: Str::limit($article->title, 40, ''),
                ($text['kecil'] ?? '') ?: (($text['besar'] ?? '') ? $article->title : ''),
                $article->category?->name ?? 'agusp.id',
                $article->category?->accent ?? '#4f46e5',
                $article->id,
            );
            Storage::disk('public')->put($path, $image);
            $article->update(['featured_image' => $path]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function sourcesHtml(array $sources): string
    {
        $items = collect($sources)->unique('url')
            ->map(fn ($s) => '<li><a href="'.e($s['url']).'" target="_blank" rel="noopener noreferrer">'.e($s['judul']).'</a></li>');

        return '<h2>Sumber</h2><ul>'.$items->implode('').'</ul>';
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 200, '') ?: 'artikel';
        $slug = $base;
        for ($i = 2; Article::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}

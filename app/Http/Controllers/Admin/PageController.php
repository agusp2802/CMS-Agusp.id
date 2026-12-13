<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::latest('updated_at')->get()]);
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page(['status' => 'draft'])]);
    }

    public function store(Request $request)
    {
        $page = new Page;
        $this->save($request, $page);
        Audit::log('pages', 'create', 'Membuat halaman: '.$page->title, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Halaman dibuat.');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $this->save($request, $page);
        Audit::log('pages', 'update', 'Memperbarui halaman: '.$page->title, $page);

        return back()->with('success', 'Halaman disimpan.');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        Audit::log('pages', 'delete', 'Menghapus halaman: '.$page->title, $page);

        return redirect()->route('admin.pages.index')->with('success', 'Halaman dipindahkan ke sampah.');
    }

    private function save(Request $request, Page $page): void
    {
        $reserved = ['admin', 'artikel', 'kategori', 'tag', 'cari', 'sitemap', 'up', 'storage', 'build'];
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);
        $slug = Str::slug(($data['slug'] ?? null) ?: $data['title']);
        if (in_array($slug, $reserved, true) || Page::withTrashed()->where('slug', $slug)->where('id', '!=', $page->id ?? 0)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $page->fill([
            'title' => $data['title'],
            'slug' => $slug,
            'body' => $data['body'],
            'status' => $data['status'],
            'workflow_status' => $data['status'] === 'published' ? 'approved' : 'draft',
            'published_at' => $data['status'] === 'published' ? ($page->published_at ?? now()) : $page->published_at,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ])->save();
    }
}

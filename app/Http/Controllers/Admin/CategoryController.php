<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', [
            'categories' => Category::withCount('articles')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $category = Category::create($this->validated($request));
        Audit::log('categories', 'create', 'Membuat kategori: '.$category->name, $category);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));
        Audit::log('categories', 'update', 'Memperbarui kategori: '.$category->name, $category);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->articles()->withTrashed()->exists()) {
            return back()->with('error', 'Kategori masih dipakai artikel. Pindahkan artikelnya dulu.');
        }
        $category->delete();
        Audit::log('categories', 'delete', 'Menghapus kategori: '.$category->name);

        return back()->with('success', 'Kategori dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        abort_if(Category::where('slug', $data['slug'])->where('id', '!=', $category?->id ?? 0)->exists(), 422, 'Nama kategori sudah dipakai.');

        return $data;
    }
}

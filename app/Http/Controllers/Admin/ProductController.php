<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        return view('admin.products.index', [
            'products' => Product::withCount(['orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid')])
                ->withSum(['orders as revenue' => fn ($q) => $q->where('status', 'paid')], 'amount')
                ->orderByDesc('is_featured')->orderBy('sort_order')->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['status' => 'draft', 'type' => 'template', 'price' => 0])]);
    }

    public function store(Request $request)
    {
        $product = new Product;
        $this->save($request, $product);
        Audit::log('products', 'create', 'Membuat produk: '.$product->name, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Produk dibuat.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $this->save($request, $product);
        Audit::log('products', 'update', 'Memperbarui produk: '.$product->name, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Produk disimpan.');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        Audit::log('products', 'delete', 'Menghapus produk: '.$product->name, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk dihapus. Riwayat pesanannya tetap tersimpan.');
    }

    private function save(Request $request, Product $product): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'lt:price'],
            'features' => ['nullable', 'string', 'max:3000'],
            'version' => ['nullable', 'string', 'max:30'],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'delivery_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'product_file' => ['nullable', 'file', 'max:204800'], // 200 MB
            'remove_cover' => ['nullable', 'boolean'],
            'remove_file' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ], ['sale_price.lt' => 'Harga promo harus lebih kecil dari harga normal.']);

        $slug = Str::slug(($data['slug'] ?? null) ?: $data['name']);
        $base = $slug;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->where('id', '!=', $product->id ?? 0)->exists()) {
            $slug = $base.'-'.$i++;
        }

        if ($request->boolean('remove_cover') && $product->cover_image) {
            Storage::disk('public')->delete($product->cover_image);
            $product->cover_image = null;
        }
        if ($request->hasFile('cover_image')) {
            $product->cover_image && Storage::disk('public')->delete($product->cover_image);
            $product->cover_image = $request->file('cover_image')->store('products', 'public');
        }
        if ($request->boolean('remove_file') && $product->file_path) {
            Storage::disk('local')->delete($product->file_path);
            $product->file_path = $product->file_name = null;
        }
        if ($request->hasFile('product_file')) {
            $product->file_path && Storage::disk('local')->delete($product->file_path);
            $file = $request->file('product_file');
            $product->file_path = $file->store('products', 'local'); // privat, tidak bisa diakses publik
            $product->file_name = $file->getClientOriginalName();
        }

        $product->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'tagline' => $data['tagline'] ?? null,
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'price' => $data['price'],
            'sale_price' => $data['sale_price'] ?? null,
            'features' => collect(preg_split('/\r?\n/', (string) ($data['features'] ?? '')))->map(fn ($f) => trim($f))->filter()->values()->all(),
            'version' => $data['version'] ?? null,
            'demo_url' => $data['demo_url'] ?? null,
            'delivery_url' => $data['delivery_url'] ?? null,
            'status' => $data['status'],
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => $data['sort_order'] ?? 0,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ])->save();
    }
}

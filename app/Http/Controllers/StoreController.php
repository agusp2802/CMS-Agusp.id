<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;

class StoreController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [function ($request, $next) {
            abort_unless(Setting::current()->store_enabled ?? true, 404);

            return $next($request);
        }];
    }

    public function index(Request $request)
    {
        $type = $request->query('jenis');

        return view('store.index', [
            'products' => Product::published()
                ->when($type && isset(Product::TYPES[$type]), fn ($q) => $q->where('type', $type))
                ->orderByDesc('is_featured')->orderBy('sort_order')->latest()->paginate(12)->withQueryString(),
            'types' => Product::published()->selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type'),
            'activeType' => $type,
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->status === 'published', 404);

        return view('store.show', [
            'product' => $product,
            'others' => Product::published()->whereKeyNot($product->id)->orderByDesc('is_featured')->take(3)->get(),
        ]);
    }

    public function checkout(Request $request, Product $product)
    {
        abort_unless($product->status === 'published', 404);

        if ($request->filled('website')) {
            return back(); // honeypot
        }

        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:100'],
            'buyer_email' => ['required', 'email', 'max:150'],
            'buyer_phone' => ['nullable', 'string', 'max:30'],
            'buyer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = Order::create($data + [
            'product_id' => $product->id,
            'amount' => $product->final_price,
            'status' => 'pending',
            'payment_method' => $product->is_free ? 'free' : 'manual_transfer',
        ]);

        if ($product->is_free) {
            $order->markPaid();
        }

        return redirect()->route('order.show', ['code' => $order->code, 't' => $order->download_token]);
    }

    public function order(Request $request, string $code)
    {
        $order = $this->findOrder($request, $code);

        return view('store.order', ['order' => $order->load('product'), 'site' => Setting::current()]);
    }

    public function uploadProof(Request $request, string $code)
    {
        $order = $this->findOrder($request, $code);
        abort_if(in_array($order->status, ['paid', 'cancelled'], true), 403);

        $request->validate(['payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096']]);

        if ($order->payment_proof) {
            Storage::disk('local')->delete($order->payment_proof);
        }
        $order->update([
            'payment_proof' => $request->file('payment_proof')->store('payment-proofs', 'local'),
            'status' => 'awaiting_review',
        ]);

        return back()->with('status', 'Bukti pembayaran terkirim. Kami akan memverifikasi secepatnya.');
    }

    public function download(string $token)
    {
        $order = Order::with('product')->where('download_token', $token)->firstOrFail();
        abort_unless($order->is_paid, 403, 'Pesanan belum lunas.');
        $product = $order->product;

        $order->increment('download_count');

        if ($product->file_path && Storage::disk('local')->exists($product->file_path)) {
            return Storage::disk('local')->download($product->file_path, $product->file_name ?: basename($product->file_path));
        }
        if ($product->delivery_url) {
            return redirect()->away($product->delivery_url);
        }

        abort(404, 'File produk belum tersedia. Silakan hubungi penjual.');
    }

    private function findOrder(Request $request, string $code): Order
    {
        $order = Order::where('code', $code)->firstOrFail();
        abort_unless(hash_equals($order->download_token, (string) $request->query('t')), 404);

        return $order;
    }
}

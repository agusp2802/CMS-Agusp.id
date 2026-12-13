<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

        $customer = $request->user('customer');

        // Sudah pernah membeli (lunas)? Langsung arahkan ke pesanan itu, jangan bayar dua kali.
        $owned = $customer->orders()->where('product_id', $product->id)->where('status', 'paid')->first();
        if ($owned) {
            return redirect()->route('order.show', ['code' => $owned->code, 't' => $owned->download_token])
                ->with('status', 'Kamu sudah memiliki produk ini.');
        }

        $methods = array_keys(self::methods());
        $data = $request->validate([
            'buyer_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'buyer_note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => [$product->is_free ? 'nullable' : 'required', Rule::in($methods)],
        ], ['payment_method.required' => 'Pilih metode pembayaran.', 'payment_method.in' => 'Metode pembayaran tidak tersedia.']);

        $order = Order::create([
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'buyer_name' => $customer->name,
            'buyer_email' => $customer->email,
            'buyer_phone' => $data['buyer_phone'] ?? $customer->phone,
            'buyer_note' => $data['buyer_note'] ?? null,
            'amount' => $product->final_price,
            'status' => 'pending',
            'payment_method' => $product->is_free ? 'free' : $data['payment_method'],
        ]);

        if ($product->is_free) {
            $order->markPaid();
        } elseif ($order->payment_method === 'midtrans') {
            return $this->startMidtrans($order);
        }

        return redirect()->route('order.show', ['code' => $order->code, 't' => $order->download_token]);
    }

    /** Metode pembayaran yang aktif di pengaturan. */
    public static function methods(): array
    {
        $s = Setting::current();

        return array_filter([
            'midtrans' => Midtrans::make()->enabled() ? Order::METHODS['midtrans'] : null,
            'manual_transfer' => ($s->manual_transfer_enabled ?? true) ? Order::METHODS['manual_transfer'] : null,
        ]);
    }

    /** Bayar ulang / ganti metode untuk pesanan yang belum lunas. */
    public function pay(Request $request, string $code)
    {
        $order = $this->findOrder($request, $code);
        abort_if($order->is_paid || $order->amount === 0, 403);
        $data = $request->validate(['payment_method' => ['required', Rule::in(array_keys(self::methods()))]]);

        $order->forceFill(['payment_method' => $data['payment_method']]);
        if ($order->status === 'cancelled') {
            $order->status = 'pending';
        }
        $order->save();

        if ($order->payment_method === 'midtrans') {
            // Transaksi Snap yang masih berlaku dipakai lagi; yang kedaluwarsa/gagal dibuat baru.
            if ($order->gateway_url && $order->gateway_status === 'pending' && $order->updated_at->gt(now()->subHours(23))) {
                return redirect()->away($order->gateway_url);
            }

            return $this->startMidtrans($order);
        }

        return redirect()->route('order.show', ['code' => $order->code, 't' => $order->download_token]);
    }

    private function startMidtrans(Order $order)
    {
        $back = redirect()->route('order.show', ['code' => $order->code, 't' => $order->download_token]);
        try {
            Midtrans::make()->createTransaction($order);
        } catch (\Throwable $e) {
            return $back->withErrors(['payment' => 'Pembayaran online sedang tidak bisa dibuka. Coba lagi sebentar, atau pilih transfer manual.']);
        }

        return redirect()->away($order->gateway_url);
    }

    public function order(Request $request, string $code)
    {
        $order = $this->findOrder($request, $code);

        // Webhook tidak sampai ke localhost, jadi saat pembeli kembali kita cek status langsung ke Midtrans.
        if ($order->payment_method === 'midtrans' && ! $order->is_paid && $order->gateway_ref && Midtrans::make()->enabled()) {
            try {
                $status = Midtrans::make()->status($order->gateway_ref);
                if (isset($status['transaction_status'])) {
                    Midtrans::apply($order, $status);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('store.order', [
            'order' => $order->load('product'),
            'site' => Setting::current(),
            'methods' => self::methods(),
        ]);
    }

    public function uploadProof(Request $request, string $code)
    {
        $order = $this->findOrder($request, $code);
        abort_if(in_array($order->status, ['paid', 'cancelled'], true) || $order->payment_method !== 'manual_transfer', 403);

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
        $owner = $order->customer_id && $order->customer_id === $request->user('customer')?->id;
        abort_unless($owner || hash_equals($order->download_token, (string) $request->query('t')), 404);

        return $order;
    }
}

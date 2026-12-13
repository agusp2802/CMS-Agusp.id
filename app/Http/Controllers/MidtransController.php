<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Penerima notifikasi (webhook) Midtrans. Tanpa CSRF, diverifikasi lewat signature_key. */
class MidtransController extends Controller
{
    public function notify(Request $request)
    {
        $midtrans = Midtrans::make();
        $n = $request->json()->all() ?: $request->all();

        if (! $midtrans->enabled() || ! $midtrans->validSignature($n)) {
            Log::warning('Notifikasi Midtrans ditolak (signature tidak valid atau Midtrans nonaktif).', ['order_id' => $n['order_id'] ?? null, 'ip' => $request->ip()]);

            return response()->json(['message' => 'invalid signature'], 403);
        }

        $order = Order::where('gateway_ref', (string) $n['order_id'])->first();
        if (! $order) {
            // Notifikasi uji dari dashboard Midtrans memakai order_id acak: balas 200 agar tidak diulang terus.
            return response()->json(['message' => 'order not found, ignored']);
        }

        // Jangan percaya isi notifikasi mentah: ambil status resmi dari API Midtrans bila bisa.
        $status = rescue(fn () => $midtrans->status($order->gateway_ref), [], false);
        Midtrans::apply($order, ($status['transaction_status'] ?? null) ? $status : $n);

        return response()->json(['message' => 'ok', 'status' => $order->status]);
    }
}

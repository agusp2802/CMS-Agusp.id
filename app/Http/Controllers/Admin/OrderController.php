<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        return view('admin.orders.index', [
            'orders' => Order::with('product')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                    ->where('code', 'like', '%'.$request->q.'%')
                    ->orWhere('buyer_email', 'like', '%'.$request->q.'%')
                    ->orWhere('buyer_name', 'like', '%'.$request->q.'%')))
                ->latest()->paginate(20)->withQueryString(),
            'counts' => Order::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'revenue' => (int) Order::where('status', 'paid')->sum('amount'),
            'revenueMonth' => (int) Order::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'status' => $status,
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('product')]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'paid') {
            $order->markPaid();
        } else {
            if ($order->is_paid) {
                $order->product()->where('sales_count', '>', 0)->decrement('sales_count');
            }
            $order->status = $data['status'];
        }
        $order->admin_note = $data['admin_note'] ?? $order->admin_note;
        $order->save();
        Audit::log('orders', 'update', "Pesanan {$order->code}: {$order->status_label}", $order);

        return back()->with('success', 'Pesanan diperbarui: '.$order->status_label.'.');
    }

    public function proof(Order $order)
    {
        abort_unless($order->payment_proof && Storage::disk('local')->exists($order->payment_proof), 404);

        return Storage::disk('local')->response($order->payment_proof, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}

<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi Midtrans Snap tanpa SDK: buat transaksi, cek status, verifikasi notifikasi.
 * Dokumentasi: https://docs.midtrans.com/reference/snap-api-overview
 */
class Midtrans
{
    public function __construct(private Setting $setting) {}

    public static function make(): self
    {
        return new self(Setting::current());
    }

    public function enabled(): bool
    {
        return (bool) $this->setting->midtrans_enabled && $this->serverKey() !== '' && filled($this->setting->midtrans_client_key);
    }

    public function production(): bool
    {
        return (bool) $this->setting->midtrans_production;
    }

    public function serverKey(): string
    {
        try {
            return (string) $this->setting->midtrans_server_key;
        } catch (\Throwable) {
            return ''; // APP_KEY berubah → kunci tidak bisa dibuka, anggap belum diisi.
        }
    }

    public function clientKey(): string
    {
        return (string) $this->setting->midtrans_client_key;
    }

    public function snapBase(): string
    {
        return $this->production() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    public function apiBase(): string
    {
        return $this->production() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    public function snapJsUrl(): string
    {
        return $this->snapBase().'/snap/snap.js';
    }

    /** Buat transaksi Snap untuk pesanan. Mengisi gateway_ref/token/url pada order. */
    public function createTransaction(Order $order): Order
    {
        $order->loadMissing('product');
        $ref = $order->code.'-'.now()->format('His');
        $payload = [
            'transaction_details' => ['order_id' => $ref, 'gross_amount' => (int) $order->amount],
            'item_details' => [[
                'id' => 'P'.$order->product_id,
                'price' => (int) $order->amount,
                'quantity' => 1,
                'name' => mb_substr($order->product->name, 0, 50),
            ]],
            'customer_details' => array_filter([
                'first_name' => mb_substr($order->buyer_name, 0, 50),
                'email' => $order->buyer_email,
                'phone' => $order->buyer_phone,
            ]),
            'callbacks' => ['finish' => route('order.show', ['code' => $order->code, 't' => $order->download_token])],
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ];

        $res = Http::withBasicAuth($this->serverKey(), '')->acceptJson()->timeout(20)
            ->post($this->snapBase().'/snap/v1/transactions', $payload);

        if (! $res->successful() || ! $res->json('token')) {
            report(new RuntimeException('Midtrans Snap gagal: '.$res->status().' '.$res->body()));
            throw new RuntimeException('Gagal menghubungi Midtrans. '.implode(' ', (array) $res->json('error_messages')));
        }

        $order->forceFill([
            'gateway_ref' => $ref,
            'gateway_token' => $res->json('token'),
            'gateway_url' => $res->json('redirect_url'),
            'gateway_status' => 'pending',
        ])->save();

        return $order;
    }

    /** Status transaksi langsung dari API Midtrans (sumber kebenaran, bukan dari isi notifikasi). */
    public function status(string $ref): array
    {
        $res = Http::withBasicAuth($this->serverKey(), '')->acceptJson()->timeout(20)
            ->get($this->apiBase().'/v2/'.rawurlencode($ref).'/status');

        return $res->successful() ? (array) $res->json() : [];
    }

    public function validSignature(array $n): bool
    {
        $expected = hash('sha512', ($n['order_id'] ?? '').($n['status_code'] ?? '').($n['gross_amount'] ?? '').$this->serverKey());

        return isset($n['signature_key']) && hash_equals($expected, (string) $n['signature_key']);
    }

    /** Terapkan status transaksi Midtrans ke pesanan. */
    public static function apply(Order $order, array $data): void
    {
        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = (string) ($data['fraud_status'] ?? 'accept');
        $amountOk = (int) round((float) ($data['gross_amount'] ?? 0)) === (int) $order->amount;

        $order->forceFill([
            'gateway_status' => $status,
            'gateway_payload' => collect($data)->only(['transaction_id', 'transaction_status', 'payment_type', 'fraud_status', 'gross_amount', 'transaction_time', 'settlement_time', 'status_code', 'va_numbers', 'issuer', 'acquirer'])->all(),
        ]);

        if ($amountOk && (in_array($status, ['settlement'], true) || ($status === 'capture' && $fraud === 'accept'))) {
            $order->save();
            $order->markPaid();

            return;
        }
        if (! $order->is_paid && in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $order->status = 'cancelled';
        }
        $order->save();
    }
}

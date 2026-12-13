<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu pembayaran',
        'awaiting_review' => 'Menunggu verifikasi',
        'paid' => 'Lunas',
        'cancelled' => 'Dibatalkan',
    ];

    protected $guarded = ['id'];

    protected $casts = ['paid_at' => 'datetime', 'gateway_payload' => 'array'];

    public const METHODS = [
        'manual_transfer' => 'Transfer manual',
        'midtrans' => 'Midtrans (VA, QRIS, e-wallet, kartu)',
        'free' => 'Gratis',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->code ??= 'INV-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
            $order->download_token ??= Str::random(48);
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? $this->payment_method;
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->status === 'paid';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function markPaid(): void
    {
        if ($this->is_paid) {
            return;
        }
        $this->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $this->product()->increment('sales_count');
    }
}

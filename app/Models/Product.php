<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'template' => 'Template',
        'ebook' => 'E-book',
        'source-code' => 'Source Code',
        'course' => 'Kelas Online',
        'plugin' => 'Plugin / Tools',
        'file' => 'File Digital',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'is_featured' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function getFinalPriceAttribute(): int
    {
        return $this->sale_price !== null && $this->sale_price < $this->price ? (int) $this->sale_price : (int) $this->price;
    }

    public function getIsFreeAttribute(): bool
    {
        return $this->final_price === 0;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        return $this->final_price < $this->price && $this->price > 0
            ? (int) round(100 - $this->final_price / $this->price * 100) : null;
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_image && Storage::disk('public')->exists($this->cover_image)
            ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? Str::headline($this->type);
    }

    public function getHasDeliverableAttribute(): bool
    {
        return (bool) ($this->file_path || $this->delivery_url);
    }

    public static function rupiah(int $amount): string
    {
        return $amount === 0 ? 'Gratis' : 'Rp'.number_format($amount, 0, ',', '.');
    }
}

<?php

namespace App\Models;

use App\Support\Gamehub;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Satu game di game.agusp.id. Alamat logo dan klip disimpan relatif terhadap alamat gamehub. */
class Game extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['button' => 'Main sekarang', 'color_bg' => '#a90f32', 'color_button' => '#ffc629', 'is_visible' => true, 'is_builtin' => false];

    protected $casts = ['clips' => 'array', 'is_visible' => 'boolean', 'is_builtin' => 'boolean', 'position' => 'integer'];

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public function getUrlAttribute(): string
    {
        return Gamehub::url($this->slug.'/');
    }

    /** Warna tulisan yang terbaca di atas warna latar dan di atas tombol. */
    public function getStyleAttribute(): string
    {
        return sprintf('--latar:%s;--tulisan:%s;--tombol:%s;--teks:%s', $this->color_bg, Gamehub::textOn($this->color_bg), $this->color_button, Gamehub::textOn($this->color_button));
    }
}

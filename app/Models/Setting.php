<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'theme_options' => 'array',
        'hidden_themes' => 'array',
        'store_enabled' => 'boolean',
        'seo_indexing_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'site_name' => config('app.name'),
            'active_template' => 'prism',
            'store_enabled' => true,
        ]);
    }
}

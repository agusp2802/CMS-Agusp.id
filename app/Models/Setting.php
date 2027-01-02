<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['midtrans_server_key', 'automation_token_hash'];

    protected $casts = [
        'theme_options' => 'array',
        'hidden_themes' => 'array',
        'gamehub_options' => 'array',
        'store_enabled' => 'boolean',
        'manual_transfer_enabled' => 'boolean',
        'midtrans_enabled' => 'boolean',
        'midtrans_production' => 'boolean',
        'midtrans_server_key' => 'encrypted',
        'seo_indexing_enabled' => 'boolean',
        'adsense_units_enabled' => 'boolean',
        'adsense_article_enabled' => 'boolean',
        'adsense_article_position' => 'integer',
        'adsense_end_enabled' => 'boolean',
        'automation_token_created_at' => 'datetime',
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

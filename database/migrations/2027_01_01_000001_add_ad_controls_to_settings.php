<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'adsense_units_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                // Nilai bawaan menjaga perilaku lama: unit yang slotnya terisi tetap tampil, setelah paragraf ke-3.
                $table->boolean('adsense_units_enabled')->default(true);
                $table->boolean('adsense_article_enabled')->default(true);
                $table->unsignedTinyInteger('adsense_article_position')->default(3);
                $table->boolean('adsense_end_enabled')->default(true);
            });
        }
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['adsense_units_enabled', 'adsense_article_enabled', 'adsense_article_position', 'adsense_end_enabled']));
    }
};

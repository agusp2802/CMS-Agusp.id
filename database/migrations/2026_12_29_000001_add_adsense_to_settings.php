<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'adsense_client')) {
            Schema::table('settings', function (Blueprint $table) {
                // Kosong = AdSense mati total (tanpa skrip, tanpa ads.txt).
                $table->string('adsense_client', 30)->nullable();
                $table->string('adsense_slot_article', 20)->nullable();
                $table->string('adsense_slot_end', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['adsense_client', 'adsense_slot_article', 'adsense_slot_end']));
    }
};

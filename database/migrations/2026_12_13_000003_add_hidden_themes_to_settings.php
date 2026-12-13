<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'hidden_themes')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->json('hidden_themes')->nullable()->after('theme_options');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'hidden_themes')) {
            Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('hidden_themes'));
        }
    }
};

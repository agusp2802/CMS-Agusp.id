<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'theme_options')) {
                $table->json('theme_options')->nullable()->after('active_template');
            }
            if (! Schema::hasColumn('settings', 'store_enabled')) {
                $table->boolean('store_enabled')->default(true);
                $table->text('payment_instructions')->nullable();
                $table->string('whatsapp_number', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['theme_options', 'store_enabled', 'payment_instructions', 'whatsapp_number']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('articles', 'source')) {
            Schema::table('articles', function (Blueprint $table) {
                // "otomatis" = dibuat lewat API otomatisasi (n8n). Kosong = ditulis lewat admin.
                $table->string('source', 20)->nullable()->index()->after('workflow_status');
            });
        }
        if (! Schema::hasColumn('settings', 'automation_token_hash')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('automation_token_hash', 64)->nullable();
                $table->timestamp('automation_token_created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('source'));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['automation_token_hash', 'automation_token_created_at']));
    }
};

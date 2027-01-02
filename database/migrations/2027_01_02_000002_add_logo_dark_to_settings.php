<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'logo_dark_path')) {
            Schema::table('settings', fn (Blueprint $t) => $t->string('logo_dark_path')->nullable()->after('logo_path'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'logo_dark_path')) {
            Schema::table('settings', fn (Blueprint $t) => $t->dropColumn('logo_dark_path'));
        }
    }
};

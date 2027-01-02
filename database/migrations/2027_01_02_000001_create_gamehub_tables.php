<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'gamehub_options')) {
            Schema::table('settings', fn (Blueprint $table) => $table->json('gamehub_options')->nullable());
        }
        if (! Schema::hasTable('gamehub_hits')) {
            Schema::create('gamehub_hits', function (Blueprint $table) {
                $table->id();
                $table->date('day');
                $table->string('page', 40);                 // "depan" atau slug game
                $table->unsignedInteger('views')->default(0);
                $table->unsignedInteger('visitors')->default(0);
                $table->unique(['day', 'page']);
            });
        }
        if (Schema::hasTable('games')) {
            return;
        }
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 60);
            $table->string('description', 300)->nullable();
            $table->string('button', 30)->default('Main sekarang');
            $table->string('color_bg', 7)->default('#a90f32');
            $table->string('color_button', 7)->default('#ffc629');
            $table->string('logo')->nullable();
            $table->json('clips')->nullable();               // [{id, title, video, poster}], urutannya = urutan tampil
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_builtin')->default(false);   // berkasnya dipasang lewat gamehub/vps/pasang.sh
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        $clips = fn (string $prefix, array $titles) => json_encode(collect($titles)->map(fn ($title, $key) => [
            'id' => $key, 'title' => $title, 'video' => "klip/{$prefix}-{$key}.mp4", 'poster' => "klip/{$prefix}-{$key}.webp",
        ])->values());
        $base = ['button' => 'Main sekarang', 'is_visible' => true, 'is_builtin' => true, 'created_at' => now(), 'updated_at' => now()];
        DB::table('games')->insert([
            $base + [
                'slug' => 'becak-barbar', 'name' => 'Becak Barbar', 'position' => 1, 'logo' => 'gambar/becak.svg',
                'description' => 'Balap becak 3D dari Makassar sampai Jakarta. Genjot, salip, dan tendang lawan sampai tumbang, atau keliling kota sesukamu.',
                'color_bg' => '#a90f32', 'color_button' => '#ffc629',
                'clips' => $clips('becak', ['makassar' => 'Makassar', 'bandung' => 'Bandung', 'surabaya' => 'Surabaya', 'jakarta' => 'Jakarta']),
            ],
            $base + [
                'slug' => 'gerobak-simulator', 'name' => 'Gerobak Simulator', 'position' => 2, 'logo' => 'gambar/logo.webp',
                'description' => 'Kakek mewariskan sepetak sawah, gerobak tua, dan utang Rp500.000. Bertani, beternak, dan bangun desamu. Ceritanya bersuara bahasa Indonesia.',
                'color_bg' => '#1b5f78', 'color_button' => '#f2bd45',
                'clips' => $clips('gerobak', ['bertani' => 'Tanam dan panen padi', 'gerobak' => 'Tarik gerobak ke pasar', 'ternak' => 'Rawat ternak', 'traktor' => 'Bajak pakai traktor']),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
        Schema::dropIfExists('gamehub_hits');
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('gamehub_options'));
    }
};

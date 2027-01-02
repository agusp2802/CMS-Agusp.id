<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Gamehub;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Admin → Gamehub: statistik, tampilan halaman depan, dan game di game.agusp.id. Khusus peran admin. */
class GamehubController extends Controller implements HasMiddleware
{
    private const HEX = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

    public static function middleware(): array
    {
        return [function (Request $request, \Closure $next) {
            abort_unless($request->user()->role === 'admin', 403);

            return $next($request);
        }];
    }

    public function index()
    {
        return view('admin.gamehub.index', Gamehub::stats() + ['games' => Game::query()->ordered()->get(), 'hub' => Gamehub::options()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:70'],
            'description' => ['required', 'string', 'max:200'],
            'footer' => ['nullable', 'string', 'max:200'],
            'hero_title' => ['required', 'string', 'max:80'],
            'hero_text' => ['nullable', 'string', 'max:400'],
            'hero_button' => ['required', 'string', 'max:30'],
            'hero_points' => ['nullable', 'array', 'max:3'],
            'hero_points.*' => ['nullable', 'string', 'max:80'],
            'hero_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
            'hero_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:'.Gamehub::MAX_VIDEO_MB * 1024],
            'color_header' => self::HEX,
            'color_footer' => self::HEX,
        ], ['hero_video.mimetypes' => 'Cuplikan harus MP4 atau WebM.', 'hero_video.max' => 'Ukuran cuplikan maksimal '.Gamehub::MAX_VIDEO_MB.' MB.'], ['hero_video' => 'cuplikan', 'brand' => 'nama situs', 'title' => 'judul di Google', 'description' => 'keterangan di Google', 'footer' => 'teks bawah', 'hero_title' => 'judul pembuka', 'hero_text' => 'penjelasan', 'hero_button' => 'tulisan tombol', 'hero_points.*' => 'poin', 'hero_image' => 'gambar pembuka', 'color_header' => 'warna atas', 'color_footer' => 'warna bawah']);

        $setting = Setting::query()->first() ?? new Setting;
        $old = $setting->gamehub_options['hero_image'] ?? null;
        $data['hero_points'] = array_values($data['hero_points'] ?? []);
        $data['hero_image'] = $request->boolean('reset_hero_image') ? null : $old;
        if ($request->hasFile('hero_image')) {
            $data['hero_image'] = Gamehub::storeImage((string) file_get_contents($request->file('hero_image')->getRealPath()), 'logo', 1400)
                ?? throw ValidationException::withMessages(['hero_image' => 'Gambar pembuka tidak bisa dibaca atau terlalu besar.']);
        }
        $oldVideo = $setting->gamehub_options['hero_video'] ?? null;
        $data['hero_video_on'] = $request->boolean('hero_video_on');
        $data['hero_video'] = match (true) {
            $request->hasFile('hero_video') => Gamehub::storeVideo($request->file('hero_video')),
            $request->boolean('reset_hero_video') => null,
            default => $oldVideo,
        };
        $setting->fill(['gamehub_options' => $data])->save();
        if ($oldVideo !== $data['hero_video']) {
            Gamehub::deleteMedia($oldVideo);
        }
        if ($old !== $data['hero_image']) {
            Gamehub::deleteMedia($old);
        }
        Audit::log('gamehub', 'update', 'Memperbarui tampilan gamehub');

        return redirect()->route('admin.gamehub.index')->with('success', 'Tampilan gamehub disimpan dan sudah berlaku.');
    }

    public function create()
    {
        return view('admin.gamehub.form', ['game' => new Game(['clips' => []])]);
    }

    public function store(Request $request)
    {
        $game = $this->persist($request, new Game(['position' => (int) Game::query()->max('position') + 1]));

        return redirect()->route('admin.gamehub.games.edit', $game)->with('success', "{$game->name} ditambahkan.");
    }

    public function edit(Game $game)
    {
        return view('admin.gamehub.form', ['game' => $game]);
    }

    public function save(Request $request, Game $game)
    {
        $this->persist($request, $game);

        return redirect()->route('admin.gamehub.games.edit', $game)->with('success', "{$game->name} disimpan.");
    }

    public function toggle(Game $game)
    {
        $game->update(['is_visible' => ! $game->is_visible]);
        Audit::log('gamehub', 'update', ($game->is_visible ? 'Menampilkan' : 'Menyembunyikan')." game {$game->name}", $game);

        return back()->with('success', $game->is_visible ? "{$game->name} tampil lagi di halaman depan." : "{$game->name} disembunyikan dari halaman depan. Tautan langsungnya masih bisa dibuka.");
    }

    public function move(Request $request, Game $game)
    {
        $up = $request->input('arah') === 'naik';
        $ids = Game::query()->ordered()->pluck('id')->all();
        $i = array_search($game->id, $ids, true);
        $j = $up ? $i - 1 : $i + 1;
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $id) {
                Game::query()->whereKey($id)->update(['position' => $n + 1]);
            }
        }

        return back()->with('success', 'Urutan game disimpan.');
    }

    /** Buang berkas unggahan game bawaan, kembali ke versi yang dipasang dari Mac. */
    public function restore(Game $game)
    {
        abort_unless($game->is_builtin, 404);
        Gamehub::deleteGame($game->slug);
        Audit::log('gamehub', 'update', "Mengembalikan {$game->name} ke versi bawaan", $game);

        return back()->with('success', "{$game->name} kembali ke versi bawaan.");
    }

    public function destroy(Game $game)
    {
        if ($game->is_builtin) {
            return back()->with('error', 'Game bawaan tidak bisa dihapus dari sini. Pakai Sembunyikan.');
        }
        Gamehub::deleteGame($game->slug);
        Gamehub::deleteMedia($game->logo);
        foreach ($game->clips ?? [] as $clip) {
            Gamehub::deleteMedia($clip['video'] ?? null);
            Gamehub::deleteMedia($clip['poster'] ?? null);
        }
        $game->delete();
        Audit::log('gamehub', 'delete', "Menghapus game {$game->name}");

        return redirect()->route('admin.gamehub.index')->with('success', "{$game->name} dihapus.");
    }

    private function persist(Request $request, Game $game): Game
    {
        $new = ! $game->exists;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => $new ? ['nullable', 'string', 'max:40'] : ['prohibited'],
            'description' => ['nullable', 'string', 'max:300'],
            'button' => ['required', 'string', 'max:30'],
            'color_bg' => self::HEX,
            'color_button' => self::HEX,
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'file' => [$new ? 'required' : 'nullable', 'file', 'extensions:html,htm,zip', 'max:'.Gamehub::MAX_GAME_MB * 1024],
            'clips' => ['nullable', 'array', 'max:'.Gamehub::MAX_CLIPS],
            'clips.*.title' => ['required', 'string', 'max:40'],
            'clips.*.video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:'.Gamehub::MAX_VIDEO_MB * 1024],
            'clips.*.poster' => ['nullable', 'string', 'max:2000000', 'starts_with:data:image/jpeg;base64,'],
        ], [
            'clips.*.video.mimetypes' => 'Video harus MP4 atau WebM.',
            'clips.*.video.max' => 'Ukuran tiap video maksimal '.Gamehub::MAX_VIDEO_MB.' MB.',
            'clips.*.title.required' => 'Isi judul setiap video.',
            'file.required' => 'Pilih file game: satu file HTML atau ZIP.',
            'file.extensions' => 'File game harus HTML atau ZIP.',
        ], ['name' => 'nama game', 'slug' => 'alamat', 'description' => 'keterangan', 'button' => 'tulisan tombol', 'color_bg' => 'warna latar', 'color_button' => 'warna tombol', 'file' => 'file game']);

        if ($new) {
            $game->slug = Str::slug(($data['slug'] ?? null) ?: $data['name']);
            if (! preg_match('/^[a-z0-9-]{2,40}$/', $game->slug) || in_array($game->slug, Gamehub::RESERVED, true)) {
                throw ValidationException::withMessages(['slug' => 'Alamat ini tidak bisa dipakai. Pakai 2 sampai 40 huruf kecil, angka, atau tanda hubung.']);
            }
            if (Game::query()->where('slug', $game->slug)->exists()) {
                throw ValidationException::withMessages(['slug' => "Alamat {$game->slug} sudah dipakai game lain."]);
            }
        }

        // Periksa semuanya dulu, baru menyimpan berkas.
        $old = collect($game->clips ?? [])->keyBy('id');
        foreach ($data['clips'] ?? [] as $id => $clip) {
            if (! $old->has($id) && ! $request->hasFile("clips.{$id}.video")) {
                throw ValidationException::withMessages(['clips' => "Pilih file untuk video “{$clip['title']}”."]);
            }
        }
        if ($request->hasFile('file')) {
            Gamehub::installGame($request->file('file'), $game->slug);
        }

        $unused = [];
        $clips = [];
        foreach ($data['clips'] ?? [] as $id => $clip) {
            $item = ['title' => $clip['title']] + ($old->get($id) ?? ['id' => Str::lower(Str::random(10)), 'video' => null, 'poster' => null]);
            if ($request->hasFile("clips.{$id}.video")) {
                array_push($unused, $item['video'], $item['poster']);
                $item['video'] = Gamehub::storeVideo($request->file("clips.{$id}.video"));
                $item['poster'] = filled($clip['poster'] ?? null)
                    ? Gamehub::storeImage((string) base64_decode(Str::after($clip['poster'], ','), true), 'klip', 576) : null;
            }
            $clips[] = $item;
        }
        foreach ($old->whereNotIn('id', array_column($clips, 'id')) as $gone) {
            array_push($unused, $gone['video'], $gone['poster']);
        }
        if ($request->hasFile('logo')) {
            $logo = Gamehub::storeImage((string) file_get_contents($request->file('logo')->getRealPath()), 'logo', 900)
                ?? throw ValidationException::withMessages(['logo' => 'Gambar logo tidak bisa dibaca.']);
            $unused[] = $game->logo;
            $game->logo = $logo;
        } elseif ($request->boolean('remove_logo')) {
            $unused[] = $game->logo;
            $game->logo = null;
        }

        $game->fill([
            'name' => $data['name'], 'description' => $data['description'] ?? null, 'button' => $data['button'],
            'color_bg' => strtolower($data['color_bg']), 'color_button' => strtolower($data['color_button']), 'clips' => $clips,
        ])->save();
        array_map(Gamehub::deleteMedia(...), $unused);
        Audit::log('gamehub', $new ? 'create' : 'update', ($new ? 'Menambah' : 'Memperbarui')." game {$game->name}", $game);

        return $game;
    }
}

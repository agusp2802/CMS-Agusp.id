<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Support\Gamehub;
use Illuminate\Http\Request;

/** Halaman depan game.agusp.id dan penghitung kunjungannya. */
class GamehubController extends Controller
{
    public function home()
    {
        return view('gamehub.home', ['hub' => Gamehub::options(), 'games' => Game::query()->where('is_visible', true)->ordered()->get()]);
    }

    public function hit(Request $request)
    {
        $page = (string) $request->input('bagian');
        $outside = ! in_array($request->header('Sec-Fetch-Site', 'same-origin'), ['same-origin', 'none'], true);
        $bot = preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse/i', (string) $request->userAgent());
        if (! $outside && ! $bot && ($page === Gamehub::HOME || Game::query()->where('slug', $page)->exists())) {
            Gamehub::hit($page, $request->boolean('baru'));
        }

        return response()->noContent();
    }
}

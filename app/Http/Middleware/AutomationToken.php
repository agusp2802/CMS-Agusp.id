<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pintu API otomatisasi: hanya menerima token yang dibuat di Admin → Pengaturan (yang tersimpan cuma hash-nya). */
class AutomationToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $hash = (string) Setting::current()->automation_token_hash;
        $token = (string) $request->bearerToken();

        if ($hash === '' || $token === '' || ! hash_equals($hash, hash('sha256', $token))) {
            return response()->json(['message' => 'Token otomatisasi tidak valid.'], 401);
        }

        return $next($request);
    }
}

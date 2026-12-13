<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        // Halaman admin selalu memakai guard "web" (akun pembeli punya guard "customer" sendiri).
        Auth::shouldUse('web');
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->is_active || ! in_array($user->role, ['admin', 'editor'], true)) {
            Auth::logout();

            return redirect()->route('admin.login')->withErrors(['email' => 'Akun ini tidak punya akses ke dashboard.']);
        }

        return $next($request);
    }
}

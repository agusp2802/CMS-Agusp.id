<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Satu alamat untuk satu halaman: www, /index.php, dan garis miring di akhir dialihkan (301). */
class CanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        $path = $request->getPathInfo();
        $www = $request->getHost() === 'www.'.parse_url((string) config('app.url'), PHP_URL_HOST);
        $index = str_ends_with($request->getBaseUrl(), '/index.php');
        $slash = $path !== '/' && str_ends_with($path, '/');

        if (! $www && ! $index && ! $slash) {
            return $next($request);
        }

        $root = $www ? rtrim((string) config('app.url'), '/') : $request->getSchemeAndHttpHost().$request->getBasePath();
        $query = $request->server->get('QUERY_STRING');

        return redirect()->away($root.(rtrim($path, '/') ?: '/').($query ? '?'.$query : ''), 301);
    }
}

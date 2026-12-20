<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Siteyi yalnız okuyan ziyaretçiye çerez bırakılmaz ve oturum açılmaz. Panelde ya da form hatasında oturum gerekir. */
class NoSessionForVisitors
{
    public function handle(Request $request, Closure $next): mixed
    {
        $reads = (in_array($request->getMethod(), ['GET', 'HEAD'], true) && ! $request->query->has('form')) || $request->is('sayac');

        if ($reads && ! $request->is('yonetim*', 'livewire*') && ! $request->cookies->has(config('session.cookie'))) {
            config(['session.driver' => 'array']);
            $response = $next($request);
            $response->headers->removeCookie(config('session.cookie'));

            return $response;
        }

        return $next($request);
    }
}

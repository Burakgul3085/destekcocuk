<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Türkçe kök adreste, İngilizce /en altında; hata sayfaları da adrese göre doğru dilde çıkar. */
class SetLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        app()->setLocale($request->is('en', 'en/*') ? 'en' : 'tr');

        return $next($request);
    }
}

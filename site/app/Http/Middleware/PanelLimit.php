<?php

namespace App\Http\Middleware;

use App\Support\Shield;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panel adreslerini istek yağmurundan korur; girişten önce, veritabanına gidilmeden çalışır */
class PanelLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        return ($request->is('yonetim*', 'livewire*') ? Shield::check($request, 'panel', Shield::PANEL) : null) ?? $next($request);
    }
}

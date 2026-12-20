<?php

use App\Http\Middleware\NoSessionForVisitors;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Redirects;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([SecurityHeaders::class, SetLocale::class, NoSessionForVisitors::class]);
        // Sunucuda yalnız sitenin kendi adresiyle gelen istek kabul edilir: sahte adresle e-posta bağlantısı ya da sayfa kopyası üretilemez
        $middleware->trustHosts();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Adresi değişmiş sayfaya eski adresten gelen, yeni adrese gider
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->isMethod('GET') && ! $request->is('yonetim*', 'livewire*') && ($to = Redirects::find($request))) {
                return redirect($to, 301);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

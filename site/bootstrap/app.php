<?php

use App\Http\Middleware\NoSessionForVisitors;
use App\Http\Middleware\PanelLimit;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Redirects;
use App\Support\Shield;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([SecurityHeaders::class, SetLocale::class, PanelLimit::class, NoSessionForVisitors::class]);
        // Sunucuda yalnız sitenin kendi adresiyle gelen istek kabul edilir: sahte adresle e-posta bağlantısı ya da sayfa kopyası üretilemez
        $middleware->trustHosts();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Adresi değişmiş sayfaya eski adresten gelen, yeni adrese gider
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('yonetim*', 'livewire*')) {
                return;
            }
            if (Shield::isScan($request->getPathInfo())) {
                Shield::noteOnce($request, 'tarama');

                // Açık arayan robota sayfa çizilmez, yalnız "yok" denir
                return response('404', 404)->header('Content-Type', 'text/plain; charset=UTF-8');
            }
            if ($blocked = Shield::check($request, 'yok', Shield::PAGES)) {
                return $blocked;
            }
            if ($request->isMethod('GET') && ($to = Redirects::find($request))) {
                return redirect($to, 301);
            }
        });
        // Süper yöneticiye özel ekranı açmaya çalışan yönetici sayılır; cevabı değişmez
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 403 && $request->is('yonetim*', 'livewire*') && $request->user()) {
                Shield::noteOnce($request, 'yetki');
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

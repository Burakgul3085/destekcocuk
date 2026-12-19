<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BuyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SetController;
use App\Http\Middleware\CachePage;
use Illuminate\Support\Facades\Route;

// Dil, adresten anlaşılır (SetLocale): Türkçe kökte, İngilizce /en altında
$pages = fn (array $path) => function () use ($path) {
    Route::middleware(CachePage::class)->group(function () use ($path) {
        Route::get('/', HomeController::class)->name('home');
        Route::get($path['books'], [BookController::class, 'index'])->name('books.index');
        Route::get("{$path['books']}/{slug}", [BookController::class, 'show'])->name('books.show');
        Route::get($path['series'], [SeriesController::class, 'index'])->name('series.index');
        Route::get("{$path['series']}/{slug}", [SeriesController::class, 'show'])->name('series.show');
        Route::get($path['sets'], [SetController::class, 'index'])->name('sets.index');
        Route::get("{$path['sets']}/{slug}", [SetController::class, 'show'])->name('sets.show');
    });
    Route::get($path['search'], [BookController::class, 'search'])->middleware('throttle:120,1')->name('search');
    Route::get('git/{type}/{id}', BuyController::class)->whereIn('type', ['baski', 'set'])->whereNumber('id')->middleware('throttle:60,1')->name('buy');
};

Route::name('tr.')->group($pages(['books' => 'kitaplar', 'series' => 'seriler', 'sets' => 'setler', 'search' => 'ara']));
Route::prefix('en')->name('en.')->group($pages(['books' => 'books', 'series' => 'series', 'sets' => 'sets', 'search' => 'search']));

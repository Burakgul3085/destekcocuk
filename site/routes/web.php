<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BuyController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SetController;
use App\Http\Middleware\CachePage;
use App\Models\Comment;
use App\Models\Page;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
        Route::get($path['people'], [PersonController::class, 'index'])->name('people.index');
        Route::get("{$path['people']}/{slug}", [PersonController::class, 'show'])->name('people.show');
        Route::get('blog', [PostController::class, 'index'])->name('posts.index');
        Route::get("blog/{$path['category']}/{slug}", [PostController::class, 'index'])->name('posts.category');
        Route::get('blog/{slug}', [PostController::class, 'show'])->name('posts.show');
    });
    // Ziyaretçinin oturumu yok, sayfalar hazır kopyadan gelir: sahte istek koruması yerine hız sınırı ve onay var
    Route::post('yorum/{type}/{id}', CommentController::class)->whereIn('type', array_keys(Comment::TYPES))->whereNumber('id')->withoutMiddleware(PreventRequestForgery::class)->middleware('throttle:30,1')->name('comments.store');
    Route::get($path['search'], [BookController::class, 'search'])->middleware('throttle:120,1')->name('search');
    Route::get('git/{type}/{id}', BuyController::class)->whereIn('type', ['baski', 'set'])->whereNumber('id')->middleware('throttle:60,1')->name('buy');
};

Route::name('tr.')->group($pages(['books' => 'kitaplar', 'series' => 'seriler', 'sets' => 'setler', 'people' => 'yazarlar-cizerler', 'category' => 'kategori', 'search' => 'ara']));
Route::prefix('en')->name('en.')->group($pages(['books' => 'books', 'series' => 'series', 'sets' => 'sets', 'people' => 'authors', 'category' => 'category', 'search' => 'search']));

// Panelden açılan sayfalar kök adreste durur (/hakkimizda); sitenin kendi adresleri bu adları alamaz
foreach (['tr' => '', 'en' => 'en/'] as $locale => $prefix) {
    Route::get("{$prefix}{slug}", PageController::class)->where('slug', '(?!(?:'.implode('|', Page::RESERVED).')$)[a-z0-9-]+')->middleware(CachePage::class)->name("{$locale}.pages.show");
}

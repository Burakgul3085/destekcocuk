<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BuyController;
use App\Http\Controllers\ColouringController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SetController;
use App\Http\Controllers\VisitController;
use App\Http\Middleware\CachePage;
use App\Http\Middleware\SameSite;
use App\Models\Comment;
use App\Models\Page;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Dil, adresten anlaşılır (SetLocale): Türkçe kökte, İngilizce /en altında
$pages = fn (array $path) => function () use ($path) {
    Route::withoutMiddleware(PreventRequestForgery::class)->middleware(CachePage::class)->group(function () use ($path) {
        Route::get('/', HomeController::class)->name('home');
        Route::get($path['books'], [BookController::class, 'index'])->name('books.index');
        Route::get("{$path['books']}/{slug}", [BookController::class, 'show'])->name('books.show');
        Route::get($path['series'], [SeriesController::class, 'index'])->name('series.index');
        Route::get("{$path['series']}/{slug}", [SeriesController::class, 'show'])->name('series.show');
        Route::get($path['sets'], [SetController::class, 'index'])->name('sets.index');
        Route::get("{$path['sets']}/{slug}", [SetController::class, 'show'])->name('sets.show');
        Route::get($path['colouring'], [ColouringController::class, 'index'])->name('colouring.index');
        Route::get("{$path['colouring']}/{slug}", [ColouringController::class, 'show'])->name('colouring.show');
        Route::get($path['people'], [PersonController::class, 'index'])->name('people.index');
        Route::get("{$path['people']}/{slug}", [PersonController::class, 'show'])->name('people.show');
        Route::get('blog', [PostController::class, 'index'])->name('posts.index');
        Route::get('blog/rss', [SeoController::class, 'feed'])->name('posts.feed');
        Route::get("blog/{$path['category']}/{slug}", [PostController::class, 'index'])->name('posts.category');
        Route::get('blog/{slug}', [PostController::class, 'show'])->name('posts.show');
        Route::get($path['contact'], [ContactController::class, 'contact'])->name('contact');
        Route::get($path['bulk'], [ContactController::class, 'bulk'])->name('bulk');
        Route::get($path['newsletter'], [NewsletterController::class, 'page'])->name('newsletter');
    });
    // Ziyaretçinin oturumu yok, sayfalar hazır kopyadan gelir: jeton yerine gönderimin bu siteden geldiğine bakılır (SameSite), ayrıca hız sınırı ve onay var
    Route::withoutMiddleware(PreventRequestForgery::class)->middleware([SameSite::class, 'throttle:gonderim'])->group(function () use ($path) {
        Route::post('yorum/{type}/{id}', CommentController::class)->whereIn('type', array_keys(Comment::TYPES))->where('id', '\d{1,15}')->name('comments.store');
        Route::post('form/{id}', FormController::class)->where('id', '\d{1,15}')->name('forms.store');
        Route::post($path['newsletter'], [NewsletterController::class, 'store'])->name('newsletter.store');
        foreach (['confirm', 'leave'] as $step) {
            Route::match(['get', 'post'], "{$path['newsletter']}/{$path[$step]}/{token}", [NewsletterController::class, $step])->where('token', '[A-Za-z0-9]{48}')->name("newsletter.{$step}")
                // Çıkış düğmesine posta programı da basabilir; üyeliği bitirmek için gizli bağlantı yeter
                ->withoutMiddleware($step === 'leave' ? [SameSite::class] : []);
        }
    });
    Route::get($path['search'], SearchController::class)->middleware('throttle:arama')->name('search');
    Route::get('git/{type}/{id}', BuyController::class)->whereIn('type', ['baski', 'set'])->where('id', '\d{1,15}')->middleware('throttle:satinal')->name('buy');
};

Route::name('tr.')->group($pages(['books' => 'kitaplar', 'series' => 'seriler', 'sets' => 'setler', 'colouring' => 'boyama', 'people' => 'yazarlar-cizerler', 'category' => 'kategori', 'search' => 'ara', 'contact' => 'iletisim', 'bulk' => 'toplu-alim', 'newsletter' => 'bulten', 'confirm' => 'onay', 'leave' => 'cikis']));
Route::prefix('en')->name('en.')->group($pages(['books' => 'books', 'series' => 'series', 'sets' => 'sets', 'colouring' => 'colouring', 'people' => 'authors', 'category' => 'category', 'search' => 'search', 'contact' => 'contact', 'bulk' => 'bulk-orders', 'newsletter' => 'newsletter', 'confirm' => 'confirm', 'leave' => 'unsubscribe']));

Route::middleware('throttle:dosyalar')->group(function () {
    Route::get('robots.txt', [SeoController::class, 'robots']);
    Route::get('favicon.ico', [SeoController::class, 'favicon']);
    Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
});
Route::post('sayac', VisitController::class)->withoutMiddleware(PreventRequestForgery::class)->middleware([SameSite::class, 'throttle:sayac'])->name('sayac');
Route::post('boyama-bitti', [ColouringController::class, 'finished'])->withoutMiddleware(PreventRequestForgery::class)->middleware([SameSite::class, 'throttle:sayac'])->name('boyama.bitti');

// Panelden açılan sayfalar kök adreste durur (/hakkimizda); sitenin kendi adresleri bu adları alamaz
foreach (['tr' => '', 'en' => 'en/'] as $locale => $prefix) {
    Route::get("{$prefix}{slug}", PageController::class)->where('slug', '(?!(?:'.implode('|', Page::RESERVED).')$)[a-z0-9-]+')->withoutMiddleware(PreventRequestForgery::class)->middleware(CachePage::class)->name("{$locale}.pages.show");
}

<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Models\Series;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Adresi değişen sayfaya eski adresten gelen, yeni adrese kalıcı olarak (301) gönderilir; Google da yeni adresi öğrenir */
class Redirects
{
    /** @var array<class-string<Model>, array{0: string, 1: string}> model => [sayfa, Links türü] */
    private const ROUTES = [
        Book::class => ['books.show', 'kitap'], Series::class => ['series.show', 'seri'], BookSet::class => ['sets.show', 'set'], Person::class => ['people.show', 'kisi'],
        Post::class => ['posts.show', 'yazi'], Page::class => ['pages.show', 'icerik'], PostCategory::class => ['posts.category', 'kategori'],
        Colouring::class => ['colouring.show', 'boyama'],
    ];

    /** Kaydın adresi değişirken çağrılır (HasSlug) */
    public static function moved(Model $model, string $old, string $new): void
    {
        if (! [$route, $type] = self::ROUTES[$model::class] ?? null) {
            return;
        }
        foreach (['tr', 'en'] as $locale) {
            Redirect::updateOrCreate(['path' => self::path(lroute($route, $old, $locale))], ['target' => "{$type}:{$model->getKey()}", 'url' => null, 'is_auto' => true]);
            // Yeni adres eskiden başka bir sayfaya yönleniyorduysa o yönlendirme kalkar
            Redirect::where('path', self::path(lroute($route, $new, $locale)))->delete();
        }
    }

    /** Bulunamayan adres için gidilecek yer */
    public static function find(Request $request): ?string
    {
        $path = self::path($request->getPathInfo());
        $row = Redirect::where('path', $path)->first();
        $to = $row ? Links::resolve($row->target, $row->url)['adres'] ?? null : null;
        if (! $to || self::path($to) === $path) {
            return null;
        }
        Redirect::whereKey($row->getKey())->toBase()->update(['hits' => $row->hits + 1, 'last_used_at' => now()]);
        $query = $request->getQueryString();

        return $to.($query && ! str_contains($to, '?') ? "?{$query}" : '');
    }

    public static function path(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return '/'.trim(rawurldecode($path), '/');
    }
}

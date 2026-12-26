<?php

namespace App\Support;

use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Panelden seçilen bağlantı hedefleri: menü, ana sayfa düğmeleri, sahnedeki parçalar.
 * Hedef "tür:numara" olarak saklanır; kaydın adresi değişse de bağlantı bozulmaz, kayıt yayından kalkınca bağlantı da kalkar.
 */
class Links
{
    public const PAGES = [
        'home' => 'Ana sayfa', 'books.index' => 'Bütün kitaplar', 'series.index' => 'Seriler', 'sets.index' => 'Setler', 'colouring.index' => 'Boyama atölyesi', 'people.index' => 'Yazarlar ve çizerler', 'posts.index' => 'Blog',
        'bulk' => 'Toplu alım', 'contact' => 'İletişim', 'newsletter' => 'Bülten üyeliği',
    ];

    /** @var array<string, array{0: class-string<Model>, 1: string}> tür => [model, seçim listesindeki başlık] */
    private const RECORDS = [
        'yas' => [AgeGroup::class, 'Yaş grubu'], 'tur' => [Genre::class, 'Tür'], 'seri' => [Series::class, 'Seri'], 'set' => [BookSet::class, 'Set'], 'kitap' => [Book::class, 'Kitap'], 'boyama' => [Colouring::class, 'Boyama resmi'],
        'kisi' => [Person::class, 'Yazar ya da çizer'], 'icerik' => [Page::class, 'Kurumsal sayfa'], 'kategori' => [PostCategory::class, 'Blog kategorisi'], 'yazi' => [Post::class, 'Blog yazısı'],
        'bolum' => [HomeSection::class, 'Ana sayfa bölümü'],
    ];

    public const URL_PATTERN = '~^(https?://[^\s<>"\']+|/(?!/)[^\s<>"\']*)$~iu';

    /** Sitedeki adresi ve adı; hedef yayında değilse null @return array{adres: string, ad: string, dis: bool}|null */
    public static function resolve(?string $target, ?string $url = null): ?array
    {
        [$type, $key] = explode(':', (string) $target, 2) + [1 => ''];

        if ($type === 'adres') {
            return preg_match(self::URL_PATTERN, (string) $url) ? ['adres' => $url, 'ad' => preg_replace('~^https?://(www\.)?|/$~i', '', $url) ?: $url, 'dis' => ! str_starts_with($url, '/')] : null;
        }

        return PageCache::remember('hedef.'.app()->getLocale().".{$target}", function () use ($type, $key) {
            $found = match ($type) {
                'sayfa' => self::page($key),
                'yas-sira' => self::record('yas', AgeGroup::query()->skip(max(0, (int) $key - 1))->value('id')),
                default => isset(self::RECORDS[$type]) ? self::record($type, (int) $key) : null,
            };

            return $found ? $found + ['dis' => false] : null;
        });
    }

    /** Hedefi anlatan simgenin adı (Icons) */
    public static function icon(string $target): string
    {
        [$type, $key] = explode(':', $target, 2) + [1 => ''];

        return match ($type === 'sayfa' ? $key : $type) {
            'books.index', 'kitap', 'bulk' => 'kitap',
            'series.index', 'seri' => 'seri',
            'sets.index', 'set' => 'set',
            'colouring.index', 'boyama' => 'boya',
            'people.index', 'kisi' => 'kisi',
            'posts.index', 'kategori', 'yazi' => 'blog',
            'contact', 'newsletter' => 'eposta',
            'yas', 'yas-sira' => 'yas',
            'tur' => 'tur',
            'home' => 'ordek',
            'adres' => 'disari',
            default => 'sayfa',
        };
    }

    /** Panelde görünen adı; yayında olması gerekmez, kayıt silinmişse null */
    public static function name(string $target, ?string $url = null): ?string
    {
        [$type, $key] = explode(':', $target, 2) + [1 => ''];

        return match (true) {
            $type === 'adres' => $url,
            $type === 'sayfa' => self::PAGES[$key] ?? null,
            $type === 'yas-sira' => ctype_digit($key) && $key > 0 ? "{$key}. sıradaki yaş grubu" : null,
            isset(self::RECORDS[$type]) => self::RECORDS[$type][0]::find((int) $key)?->activityTitle(),
            default => null,
        };
    }

    /** @param list<string> $extra Listeye eklenecek özel hedefler @return array<string, array<string, string>> */
    public static function options(array $extra = []): array
    {
        $groups = ['Site' => collect(self::PAGES)->mapWithKeys(fn ($name, $key) => ["sayfa:{$key}" => $name])->put('adres', 'Başka bir adres yazacağım')->all()];
        if (in_array('yas-sira', $extra, true)) {
            $groups['Sıradaki yaş grubu'] = collect(range(1, 8))->mapWithKeys(fn ($n) => ["yas-sira:{$n}" => "{$n}. sıradaki yaş grubu"])->all();
        }
        foreach (self::RECORDS as $type => [$class, $title]) {
            $groups[$title] = $class::query()->latest('id')->limit(500)->get()->mapWithKeys(fn (Model $m) => ["{$type}:{$m->getKey()}" => $m->activityTitle()])->all();
        }

        return array_filter($groups);
    }

    private static function page(string $route): ?array
    {
        $live = match ($route) {
            'home', 'books.index' => true,
            'series.index' => Series::published()->exists(),
            'sets.index' => BookSet::published()->exists(),
            'colouring.index' => Colouring::published()->exists(),
            'people.index' => Person::listed()->exists(),
            'posts.index' => Post::published()->exists(),
            'bulk' => Contact::hasBulkPage(),
            'contact' => Contact::hasPage(),
            'newsletter' => Mailing::open(),
            default => false,
        };

        return $live ? ['adres' => self::path($route), 'ad' => t('menu.'.strtok($route, '.'))] : null;
    }

    private static function record(string $type, ?int $id): ?array
    {
        $hasBooks = fn (Builder $q) => $q->whereHas('books', fn ($b) => $b->published());
        [$query, $route, $param] = match ($type) {
            'yas' => [$hasBooks(AgeGroup::query()), 'books.index', 'yas'],
            'tur' => [$hasBooks(Genre::query()), 'books.index', 'tur'],
            'seri' => [Series::published(), 'series.show', 'slug'],
            'set' => [BookSet::published(), 'sets.show', 'slug'],
            'kitap' => [Book::published(), 'books.show', 'slug'],
            'boyama' => [Colouring::published(), 'colouring.show', 'slug'],
            'kisi' => [Person::listed(), 'people.show', 'slug'],
            'icerik' => [Page::published(), 'pages.show', 'slug'],
            'yazi' => [Post::published(), 'posts.show', 'slug'],
            'kategori' => [PostCategory::whereHas('posts', fn ($p) => $p->published()), 'posts.category', 'slug'],
            'bolum' => [HomeSection::where('is_visible', true), 'home', null],
        };
        $model = $id ? $query->find($id) : null;

        return match (true) {
            ! $model => null,
            $model instanceof HomeSection => ['adres' => self::path('home')."#bolum-{$id}", 'ad' => $model->text('baslik') ?: t('menu.home')],
            default => ['adres' => self::path($route, [$param => $model->slug]), 'ad' => method_exists($model, 'label') ? $model->label() : $model->name],
        };
    }

    private static function path(string $route, array $params = []): string
    {
        return route(app()->getLocale().".{$route}", $params, false);
    }
}

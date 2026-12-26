<?php

namespace App\Support;

use App\Enums\Stock;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Edition;
use App\Models\Media;
use App\Models\Person;
use App\Models\Post;
use App\Models\Series;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Google'ın sayfayı doğru anlaması için yapısal bilgi (schema.org). Sayfada görünmez, yalnız arama motorları okur. */
class Seo
{
    public static function graph(array $items): string
    {
        $items = array_values(array_filter([self::organization(), self::website(), ...$items]));

        return json_encode(['@context' => 'https://schema.org', '@graph' => self::clean($items)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    public static function organization(): array
    {
        $logo = Settings::get('site.logo') ? Media::find(Settings::get('site.logo')) : null;

        return [
            '@type' => 'Organization', '@id' => url('/').'#kurum', 'name' => Settings::get('site.name'), 'url' => lroute('home'),
            'logo' => $logo ? url($logo->url(480)) : asset('ikon.svg'), 'sameAs' => array_column(Menus::social(), 'adres'),
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite', '@id' => url('/').'#site', 'url' => lroute('home'), 'name' => Settings::get('site.name'), 'inLanguage' => app()->getLocale(), 'publisher' => ['@id' => url('/').'#kurum'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => lroute('books.index').'?q={search_term_string}'], 'query-input' => 'required name=search_term_string'],
        ];
    }

    /** @param array<string, string> $steps ad => adres */
    public static function breadcrumbs(array $steps): array
    {
        $steps = [t('menu.home') => lroute('home')] + $steps;

        return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($name, $url, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) $name, 'item' => $url],
            array_keys($steps), $steps, array_keys(array_keys($steps)))];
    }

    public static function book(Book $book, Edition $edition): array
    {
        $url = lroute('books.show', $book->slug);

        return [
            '@type' => 'Book', '@id' => "{$url}#kitap", 'name' => $edition->title ?: $book->label(), 'url' => $url,
            'image' => $edition->front ? url($edition->front->url(960)) : null,
            'description' => Str::limit($edition->description ?: $book->localized('description'), 600),
            'author' => self::people($book->authors), 'illustrator' => self::people($book->illustrators), 'translator' => self::people($edition->translators),
            'publisher' => ['@id' => url('/').'#kurum'], 'inLanguage' => $edition->language, 'isbn' => $edition->isbn, 'numberOfPages' => $edition->page_count,
            'datePublished' => $book->released_on?->toDateString(), 'genre' => $book->genres->map->label()->all(),
            'typicalAgeRange' => $book->ageGroups->map->label()->join(', ') ?: null, 'offers' => self::offer($edition, $url),
        ];
    }

    public static function set(BookSet $set): array
    {
        $url = lroute('sets.show', $set->slug);

        return ['@type' => 'Product', 'name' => $set->label(), 'url' => $url, 'image' => $set->cover ? url($set->cover->url(960)) : null, 'description' => Str::limit($set->localized('description'), 600),
            'brand' => ['@id' => url('/').'#kurum'], 'gtin13' => preg_match('/^\d{13}$/', (string) $set->isbn) ? $set->isbn : null, 'offers' => self::offer($set, $url)];
    }

    public static function colouring(Colouring $c): array
    {
        return ['@type' => 'CreativeWork', 'name' => $c->label(), 'url' => lroute('colouring.show', $c->slug), 'image' => url($c->url($c->has_sample ? 'kucuk-renkli' : 'kucuk')), 'learningResourceType' => 'Colouring page',
            'isAccessibleForFree' => true, 'publisher' => ['@id' => url('/').'#kurum'], 'isBasedOn' => $c->from_book && $c->liveBook() ? ['@type' => 'Book', 'name' => $c->book->label(), 'url' => lroute('books.show', $c->book->slug)] : null];
    }

    public static function series(Series $series): array
    {
        return ['@type' => 'BookSeries', 'name' => $series->name, 'url' => lroute('series.show', $series->slug), 'description' => Str::limit($series->localized('description'), 600),
            'publisher' => ['@id' => url('/').'#kurum'], 'hasPart' => $series->books->map(fn (Book $b) => ['@type' => 'Book', 'name' => $b->label(), 'url' => lroute('books.show', $b->slug)])->all()];
    }

    public static function person(Person $person): array
    {
        return ['@type' => 'ProfilePage', 'url' => lroute('people.show', $person->slug), 'mainEntity' => [
            '@type' => 'Person', 'name' => $person->name, 'description' => Str::limit($person->localized('bio'), 600), 'image' => $person->photo ? url($person->photo->url(960)) : null,
        ]];
    }

    public static function post(Post $post): array
    {
        $url = lroute('posts.show', $post->slug);

        return [
            '@type' => 'BlogPosting', 'headline' => Str::limit($post->label(), 110), 'url' => $url, 'mainEntityOfPage' => $url, 'description' => $post->summary(),
            'image' => $post->cover ? url($post->cover->url(1600)) : null, 'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author] : ['@id' => url('/').'#kurum'], 'publisher' => ['@id' => url('/').'#kurum'],
            'articleSection' => $post->category?->label(), 'inLanguage' => filled($post->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr',
        ];
    }

    private static function offer(Edition|BookSet $product, string $page): ?array
    {
        if ($product->price === null) {
            return null;
        }

        return [
            '@type' => 'Offer', 'price' => number_format((float) $product->price, 2, '.', ''), 'priceCurrency' => 'TRY', 'url' => $product->buyable() ? $product->shop_url : $page,
            'availability' => 'https://schema.org/'.match ($product->stock) {
                Stock::Preorder => 'PreOrder', Stock::SoldOut => 'OutOfStock', default => 'InStock'
            },
            'seller' => ['@type' => 'Organization', 'name' => 'Destek Dükkan', 'url' => 'https://'.config('panel.shop_hosts')[0]],
        ];
    }

    /** @param Collection<int, Person> $people */
    private static function people(Collection $people): array
    {
        return $people->map(fn (Person $p) => ['@type' => 'Person', 'name' => $p->name, 'url' => $p->has_profile ? lroute('people.show', $p->slug) : null])->all();
    }

    /** Boş alanlar yazılmaz */
    private static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $value = is_array($value) ? self::clean($value) : $value;
            if ($value !== null && $value !== '' && $value !== []) {
                $out[$key] = $value;
            }
        }

        return array_is_list($data) ? array_values($out) : $out;
    }
}

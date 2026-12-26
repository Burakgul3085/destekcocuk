<?php

namespace App\Support;

use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Edition;
use App\Models\Genre;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use Illuminate\Support\Str;

/**
 * Sitenin her yerinde arama: kitaplar, yazar ve çizerler, seriler, setler, kategoriler, blog yazıları ve sayfalar.
 * Dizin dil başına bir kez kurulur, içerik değişince (PageCache) yenilenir. Yalnız sitede görünen kayıtlar girer.
 */
class SiteSearch
{
    /** Eşit puanda gruplar bu sırayla gelir */
    public const GROUPS = ['kitap', 'kisi', 'seri', 'set', 'boyama', 'kategori', 'yazi', 'sayfa'];

    /**
     * @return list<array{tur: string, baslik: string, toplam: int, ogeler: list<array<string, mixed>>}>
     */
    public static function run(string $text, int $perGroup = 4): array
    {
        $words = array_slice(array_filter(explode(' ', self::fold($text))), 0, 8);
        if (! $words) {
            return [];
        }

        $hits = [];
        foreach (self::index() as $item) {
            $score = 0;
            foreach ($words as $word) {
                $hit = match (true) {
                    str_starts_with($item['a'], $word) => 4,
                    str_contains(" {$item['a']}", " {$word}") => 3,
                    str_contains($item['a'], $word) => 2,
                    str_contains($item['b'], $word) => 1,
                    default => null,
                };
                if ($hit === null) {
                    continue 2; // her kelime bir yerde geçmeli
                }
                $score += $hit;
            }
            $hits[$item['tur']][] = ['puan' => $score * 10 + $item['oncelik']] + $item;
        }

        $groups = [];
        foreach ($hits as $type => $items) {
            usort($items, fn ($x, $y) => $y['puan'] <=> $x['puan']);
            $groups[] = [
                'tur' => $type, 'baslik' => t("arama.grup.{$type}"), 'toplam' => count($items), 'en' => $items[0]['puan'],
                'ogeler' => array_map(fn ($i) => array_diff_key($i, array_flip(['a', 'b', 'puan', 'oncelik', 'tur'])), array_slice($items, 0, $perGroup)),
            ];
        }
        $order = array_flip(self::GROUPS);
        usort($groups, fn ($x, $y) => [$y['en'], $order[$x['tur']]] <=> [$x['en'], $order[$y['tur']]]);

        return array_map(fn ($g) => array_diff_key($g, ['en' => 1]), $groups);
    }

    /** Kutu boşken: menüdeki bölümler ve yaş grupları @return array{sayfalar: list<array{ad: string, adres: string}>, yaslar: list<array{ad: string, adres: string}>} */
    public static function quick(): array
    {
        return PageCache::remember('site.arama.hizli.'.app()->getLocale(), fn () => [
            'sayfalar' => collect(Menus::items('ust'))->reject(fn ($i) => $i['dis'])->map(fn ($i) => ['ad' => $i['ad'], 'adres' => $i['adres']])->values()->all(),
            'yaslar' => AgeGroup::whereHas('books', fn ($q) => $q->published())->get()->map(fn ($a) => ['ad' => $a->label(), 'adres' => lroute('books.index', ['yas' => $a->slug])])->values()->all(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private static function index(): array
    {
        return PageCache::remember('site.arama.'.app()->getLocale(), fn () => [...self::books(), ...self::people(), ...self::series(), ...self::sets(), ...self::colourings(), ...self::categories(), ...self::posts(), ...self::pages()]);
    }

    private static function item(string $type, string $name, string $url, array $rest = [], array $extra = [], int $priority = 0): array
    {
        return ['tur' => $type, 'ad' => $name, 'adres' => self::rel($url), 'alt' => null, 'gorsel' => null, 'renk' => null, 'ikon' => null, 'fiyat' => null, ...$extra,
            'a' => self::fold($name), 'b' => self::fold(implode(' ', array_filter($rest, 'is_string'))), 'oncelik' => $priority];
    }

    private static function books(): array
    {
        return Book::published()->with(['visibleEditions.front', 'visibleEditions.translators', 'authors', 'illustrators', 'series', 'ageGroups', 'genres'])->newest()->get()
            ->map(function (Book $book) {
                $edition = $book->edition();

                return self::item('kitap', $book->label(), lroute('books.show', $book->slug), [
                    $book->title, $book->title_en, $book->series?->name, ...$book->authors->pluck('name'), ...$book->illustrators->pluck('name'),
                    ...$book->visibleEditions->flatMap(fn (Edition $e) => [$e->title, ...$e->translators->pluck('name'), $e->original_title, preg_replace('/\D/', '', (string) $e->isbn)]),
                    ...$book->ageGroups->flatMap(fn ($a) => array_values($a->name)), ...$book->genres->flatMap(fn ($g) => array_values($g->name)),
                ], [
                    'alt' => $book->authors->pluck('name')->merge($book->ageGroups->map->label())->join(' · '), 'gorsel' => $edition?->front?->url(480),
                    'renk' => $book->tones($edition)[3], 'fiyat' => $edition?->price !== null ? tl($edition->price) : null,
                ], 2);
            })->all();
    }

    private static function people(): array
    {
        return Person::query()->where(fn ($q) => $q->listed()->orWhereHas('books', fn ($b) => $b->published()))
            ->with(['photo', 'books' => fn ($q) => $q->published()])->get()
            ->map(function (Person $person) {
                $roles = $person->books->pluck('pivot.role')->unique()->map(fn ($r) => t($r === 'illustrator' ? 'arama.cizer' : 'arama.yazar'))->join(', ');

                return self::item('kisi', $person->name, $person->url(), [$person->localized('bio') ? strip_tags($person->localized('bio')) : null], [
                    'alt' => trim($roles.($person->books->count() ? ' · '.self::count('arama.kitap_sayisi', $person->books->count()) : ''), ' ·'),
                    'gorsel' => $person->photo?->url(240), 'ikon' => $person->photo ? null : 'kisi',
                ], 1);
            })->all();
    }

    private static function series(): array
    {
        return Series::published()->with(['books' => fn ($q) => $q->published()->with('visibleEditions.front')])->get()
            ->map(fn (Series $s) => self::item('seri', $s->name, lroute('series.show', $s->slug), [strip_tags((string) $s->localized('description'))], [
                'alt' => t('arama.grup.seri_tek').' · '.self::count('arama.kitap_sayisi', $s->books->count()),
                'gorsel' => $s->books->first()?->edition()?->front?->url(240), 'renk' => $s->color, 'ikon' => 'seri',
            ], 1))->all();
    }

    private static function sets(): array
    {
        return BookSet::published()->with(['cover', 'books' => fn ($q) => $q->published()])->get()
            ->map(fn (BookSet $set) => self::item('set', $set->label(), lroute('sets.show', $set->slug), [$set->name, $set->name_en, strip_tags((string) $set->localized('description')), ...$set->books->pluck('title')], [
                'alt' => t('arama.grup.set_tek').' · '.self::count('arama.kitap_sayisi', $set->books->count()),
                'gorsel' => $set->cover?->url(240), 'renk' => $set->color, 'ikon' => 'set', 'fiyat' => $set->price !== null ? tl($set->price) : null,
            ], 1))->all();
    }

    private static function colourings(): array
    {
        return Colouring::published()->with('book')->ordered()->get()
            ->map(fn (Colouring $c) => self::item('boyama', $c->label(), lroute('colouring.show', $c->slug), [...array_values($c->title), 'boyama boya colouring coloring', $c->liveBook()?->label()], [
                'alt' => t('boyama.ad').' · '.t("boyama.seviye.{$c->level}"), 'gorsel' => $c->url($c->has_sample ? 'kucuk-renkli' : 'kucuk'),
            ]))->all();
    }

    private static function categories(): array
    {
        $books = fn ($q) => $q->published();

        return [
            ...AgeGroup::withCount(['books' => $books])->get()->filter(fn ($a) => $a->books_count > 0)
                ->map(fn ($a) => self::item('kategori', $a->label(), lroute('books.index', ['yas' => $a->slug]), [...array_values($a->name), 'yas age'], ['alt' => t('arama.yas_grubu').' · '.self::count('arama.kitap_sayisi', $a->books_count), 'ikon' => 'yas'], 2)),
            ...Genre::withCount(['books' => $books])->get()->filter(fn ($g) => $g->books_count > 0)
                ->map(fn ($g) => self::item('kategori', $g->label(), lroute('books.index', ['tur' => $g->slug]), array_values($g->name), ['alt' => t('arama.tur').' · '.self::count('arama.kitap_sayisi', $g->books_count), 'ikon' => 'tur'], 1)),
            ...PostCategory::withCount(['posts' => fn ($q) => $q->published()])->get()->filter(fn ($c) => $c->posts_count > 0)
                ->map(fn ($c) => self::item('kategori', $c->label(), lroute('posts.category', $c->slug), [...array_values($c->name), 'blog'], ['alt' => t('arama.blog_kategori').' · '.self::count('arama.yazi_sayisi', $c->posts_count), 'ikon' => 'blog'])),
        ];
    }

    private static function posts(): array
    {
        return Post::published()->with(['cover', 'category'])->latest('published_at')->get()
            ->map(fn (Post $post) => self::item('yazi', $post->label(), lroute('posts.show', $post->slug), [$post->localized('excerpt'), $post->category?->label(), $post->author, self::text($post->body)], [
                'alt' => collect([$post->category?->label(), $post->published_at?->translatedFormat('j F Y')])->filter()->join(' · '),
                'gorsel' => $post->cover?->url(480), 'ikon' => $post->cover ? null : 'blog',
            ]))->all();
    }

    /** Ana sayfa, menülerdeki bölümler ve paneldeki sayfalar; her sayfaya akla gelecek kelimeler eklenir */
    private static function pages(): array
    {
        $contact = Contact::info();
        $words = collect([
            lroute('home') => ['ana sayfa home', Settings::text('site.slogan')],
            lroute('books.index') => ['kitap katalog book'],
            lroute('people.index') => ['yazar cizer author illustrator'],
            lroute('contact') => ['iletisim telefon e posta adres harita whatsapp bize ulasin contact phone address map',
                ...array_column($contact['telefonlar'], 'no'), ...array_column($contact['epostalar'], 'adres'), ...array_column($contact['adresler'], 'adres')],
            lroute('bulk') => ['toplu alim okul kutuphane kurum teklif bulk school library'],
            lroute('newsletter') => ['bulten abone e posta newsletter subscribe'],
            lroute('colouring.index') => ['boyama boya resim atolye cizim colouring coloring painting'],
            lroute('posts.index') => ['blog yazi makale post'],
        ])->keyBy(fn ($v, $k) => self::rel($k))->all();

        $items = collect([['ad' => t('menu.home'), 'adres' => self::rel(lroute('home')), 'dis' => false]])
            ->when(Links::resolve('sayfa:colouring.index'), fn ($c, $page) => $c->push(['ad' => $page['ad'], 'adres' => self::rel($page['adres']), 'dis' => false]))
            ->merge(Menus::items('ust'))->merge(Menus::items('alt'))->merge(Menus::items('yasal'))
            ->reject(fn ($i) => $i['dis'])->unique('adres')
            ->map(fn ($i) => self::item('sayfa', $i['ad'], $i['adres'], $words[self::rel($i['adres'])] ?? [], ['ikon' => 'sayfa'], 3));

        $pages = Page::published()->get()->map(fn (Page $page) => self::item('sayfa', $page->label(), lroute('pages.show', $page->slug), [$page->localized('description'), Company::fill(self::text($page->body))], [
            'alt' => Str::limit((string) $page->localized('description'), 90), 'ikon' => 'sayfa',
        ], 2));

        return $items->merge($pages)->unique('adres')->values()->all();
    }

    /** İçerik bloklarındaki yazılar, aramada kullanılmak üzere (en çok 4000 harf) */
    private static function text(mixed $blocks): string
    {
        $out = [];
        array_walk_recursive($blocks, function ($v, $k) use (&$out) {
            if ($k !== 'type' && is_string($v) && ! str_starts_with($v, 'http') && mb_strlen($v) > 2) {
                $out[] = strip_tags($v);
            }
        });

        return mb_substr(implode(' ', $out), 0, 4000);
    }

    /** Sitenin kendi adresleri kökten başlar: menüdeki bağlantılarla aynı yazılır, çift kayıt olmaz */
    private static function rel(string $url): string
    {
        $root = rtrim(url('/'), '/');

        return str_starts_with($url, $root) ? (substr($url, strlen($root)) ?: '/') : $url;
    }

    private static function count(string $key, int $n): string
    {
        return str_replace(':n', (string) $n, t($key));
    }

    public static function fold(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($text))));
    }
}

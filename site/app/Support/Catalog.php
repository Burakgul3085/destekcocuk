<?php

namespace App\Support;

use App\Enums\Stock;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Edition;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Sitedeki kitap listesi: süzgeçler, sıralama, arama */
class Catalog
{
    /** Adres çubuğundaki süzgeç adları */
    public const FILTERS = ['yas', 'tur', 'seri', 'kisi', 'dil', 'durum', 'sirala', 'q'];

    public const SORTS = ['yeni', 'ad', 'ucuz', 'pahali'];

    /** Menüde yalnız içi dolu bölümler çıkar @return array<string, string> */
    public static function menu(): array
    {
        $keys = PageCache::remember('katalog.menu', fn () => array_values(array_filter([
            'books.index', Series::published()->exists() ? 'series.index' : null, BookSet::published()->exists() ? 'sets.index' : null,
        ])));

        return array_combine($keys, array_map(fn ($key) => t('menu.'.strtok($key, '.')), $keys));
    }

    /** Sonuç vermeyecek seçenek hiç gösterilmez @return array<string, array<string, string>> */
    public static function options(): array
    {
        return PageCache::remember('katalog.secenek.'.app()->getLocale(), function () {
            $editions = Edition::where('is_published', true)->whereHas('book', fn ($q) => $q->withoutTrashed()->published())->get(['id', 'language', 'stock']);
            $languages = $editions->pluck('language')->unique()->mapWithKeys(fn ($code) => [$code => Languages::name($code)])->sort();
            $stocks = collect(Stock::cases())->filter(fn ($s) => $editions->contains('stock', $s))->mapWithKeys(fn ($s) => [$s->slug() => t("durum.{$s->value}")]);

            return [
                'yas' => AgeGroup::whereHas('books', fn ($q) => $q->published())->get()->mapWithKeys(fn ($a) => [$a->slug => $a->label()])->all(),
                'tur' => Genre::whereHas('books', fn ($q) => $q->published())->get()->mapWithKeys(fn ($g) => [$g->slug => $g->label()])->all(),
                'seri' => Series::published()->orderBy('name')->pluck('name', 'slug')->all(),
                'kisi' => Person::whereHas('books', fn ($q) => $q->published())->orderBy('name')->pluck('name', 'slug')->all(),
                'dil' => $languages->count() > 1 ? $languages->all() : [],
                'durum' => $stocks->count() > 1 ? $stocks->all() : [],
            ];
        });
    }

    /** @param array<string, string> $filters */
    public static function query(array $filters): Builder
    {
        $slug = fn (string $relation, ?string $value) => fn (Builder $q) => $q->whereHas($relation, fn ($r) => $r->where('slug', $value));
        $stock = collect(Stock::cases())->first(fn ($s) => $s->slug() === ($filters['durum'] ?? null));
        $language = $filters['dil'] ?? null;

        $query = Book::published()->with(Book::CARD)
            ->when($filters['yas'] ?? null, $slug('ageGroups', $filters['yas'] ?? null))
            ->when($filters['tur'] ?? null, $slug('genres', $filters['tur'] ?? null))
            ->when($filters['seri'] ?? null, $slug('series', $filters['seri'] ?? null))
            ->when($filters['kisi'] ?? null, fn (Builder $q, $person) => $q->where(fn ($w) => $w
                ->whereHas('authors', fn ($r) => $r->where('slug', $person))->orWhereHas('illustrators', fn ($r) => $r->where('slug', $person))
                ->orWhereHas('visibleEditions.translators', fn ($r) => $r->where('slug', $person))))
            // Dil ve durum aynı baskıda aranır: "İngilizce" ve "satışta" seçilince Türkçesi satışta olan kitap gelmez
            ->when($stock || $language, fn (Builder $q) => $q->whereHas('visibleEditions', fn ($e) => $e
                ->when($language, fn ($w) => $w->where('language', $language))->when($stock, fn ($w) => $w->where('stock', $stock->value))));

        if (filled($filters['q'] ?? null)) {
            $ids = self::search($filters['q']);
            $query->whereIn('books.id', $ids);
            if ($ids && ! isset($filters['sirala'])) {
                return $query->orderByRaw('field(books.id, '.implode(',', $ids).')'); // en iyi eşleşen önce; numaralar bizden gelir
            }
        }

        $price = Edition::selectRaw('min(price)')->whereColumn('book_id', 'books.id')->where('is_published', true);

        return match ($filters['sirala'] ?? 'yeni') {
            'ad' => $query->orderBy('title')->orderBy('books.id'),
            'ucuz' => $query->orderByRaw('('.$price->toRawSql().') is null')->orderBy($price)->orderBy('books.id'),
            'pahali' => $query->orderByDesc($price)->orderBy('books.id'),
            default => $query->newest(),
        };
    }

    /** Kitap, yazar, seri, ISBN içinde arar; büyük-küçük harf ve Türkçe harf farkı gözetmez @return list<int> */
    public static function search(string $text): array
    {
        $words = array_slice(array_filter(explode(' ', self::fold($text))), 0, 8);
        if (! $words) {
            return [];
        }

        $index = PageCache::remember('katalog.arama', fn () => Book::published()->with(['visibleEditions.translators', 'authors', 'illustrators', 'series', 'ageGroups', 'genres'])->newest()->get()
            ->mapWithKeys(fn (Book $book) => [$book->id => [
                self::fold(implode(' ', [$book->title, $book->title_en, ...$book->visibleEditions->pluck('title')])),
                self::fold(implode(' ', [
                    $book->series?->name, ...$book->authors->pluck('name'), ...$book->illustrators->pluck('name'),
                    ...$book->visibleEditions->flatMap(fn (Edition $e) => [...$e->translators->pluck('name'), $e->original_title, preg_replace('/\D/', '', (string) $e->isbn)]),
                    ...$book->ageGroups->flatMap(fn ($a) => array_values($a->name)), ...$book->genres->flatMap(fn ($g) => array_values($g->name)),
                ])),
            ]])->all());

        $scores = [];
        foreach ($index as $id => [$title, $rest]) {
            $score = 0;
            foreach ($words as $word) {
                $hit = match (true) {
                    str_starts_with($title, $word) => 4,
                    str_contains(" {$title}", " {$word}") => 3,
                    str_contains($title, $word) => 2,
                    str_contains($rest, $word) => 1,
                    default => null,
                };
                if ($hit === null) {
                    continue 2; // her kelime bir yerde geçmeli
                }
                $score += $hit;
            }
            $scores[$id] = $score;
        }
        arsort($scores);

        return array_keys($scores);
    }

    /** Kitap sayfasının altındaki öneriler: aynı seri, yaş ve tür puan kazandırır @return Collection<int, Book> */
    public static function similar(Book $book, int $count = 4): Collection
    {
        $ages = $book->ageGroups->modelKeys();
        $genres = $book->genres->modelKeys();

        return Book::published()->whereKeyNot($book->getKey())->with([...Book::CARD, 'genres'])->newest()->limit(120)->get()
            ->sortByDesc(fn (Book $other) => ($book->series_id && $other->series_id === $book->series_id ? 3 : 0)
                + 2 * count(array_intersect($ages, $other->ageGroups->modelKeys())) + count(array_intersect($genres, $other->genres->modelKeys())))
            ->take($count)->values();
    }

    private static function fold(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($text))));
    }
}

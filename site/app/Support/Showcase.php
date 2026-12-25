<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Page;
use App\Models\Person;
use App\Models\Series;
use Illuminate\Support\Collection;

/** Tanıtım sayfası (Hakkımızda): açılan kitap ve yalnız bu görünüşte çıkan bölümler */
class Showcase
{
    /** pages.legal sütunundaki değeri */
    public const LOOK = 'tanitim';

    /** Bölüm türü => en çok kaç parça */
    public const BLOCKS = ['kapakcik' => 8, 'adim' => 8, 'sayi' => 6, 'grup' => 8];

    /** Bölümlerde seçilen kâğıt kesme resimler (public/gorsel/tanitim) */
    public const PICTURES = [
        'soru' => 'Soru işareti', 'kalp' => 'Kalp', 'kahkaha' => 'Kahkaha', 'merak' => 'Büyüteç', 'hayal' => 'Hayal kapısı', 'okur' => 'Açık kitap',
        'kalem' => 'Dolma kalem', 'firca' => 'Boya ve fırça', 'dil' => 'Konuşma balonları', 'duzelt' => 'Kırmızı kalem', 'uzman' => 'Kontrol listesi',
    ];

    public const COUNTS = ['elle' => 'Kendim yazacağım', 'kitap' => 'Yayındaki kitap sayısı', 'kisi' => 'Yazar ve çizer sayısı', 'seri' => 'Seri sayısı'];

    /** Açılan kitabın içinde en çok kaç kapak durur */
    private const COVERS = 5;

    /**
     * @param  array<string, mixed>  $data  bölümün panelde girilenleri
     * @param  Collection<int, Book>  $books
     * @return array<string, mixed>|null
     */
    public static function present(string $type, array $data, Collection $books): ?array
    {
        $parts = collect($data['parcalar'] ?? [])->filter(fn ($p) => is_array($p))->map(fn (array $p) => array_filter([
            'ad' => Blocks::text($p['ad'] ?? null), 'metin' => Blocks::text($p['metin'] ?? null), 'dil' => Blocks::language($p['ad'] ?? null),
            'resim' => isset(self::PICTURES[$p['resim'] ?? '']) ? $p['resim'] : null,
            'kitap' => $type === 'kapakcik' ? $books[$p['book_id'] ?? 0] ?? null : null,
            'yil' => $type === 'grup' ? Blocks::text($p['yil'] ?? null) : null,
            'sayi' => $type === 'sayi' ? self::count($p['tur'] ?? 'elle', $p['deger'] ?? null) : null,
        ], fn ($v) => filled($v)))->filter(fn (array $p) => isset($p['ad']) && ($type !== 'sayi' || isset($p['sayi'])))->take(self::BLOCKS[$type])->values();

        $block = ['tur' => $type, 'baslik' => Blocks::text($data['baslik'] ?? null), 'metin' => Blocks::text($data['metin'] ?? null), 'dil' => Blocks::language($data['baslik'] ?? null), 'parcalar' => $parts];

        if ($type === 'grup') {
            $block['markalar'] = ($data['logolar'] ?? true) ? Menus::brands() : collect();

            return $parts->isEmpty() && $block['markalar']->isEmpty() && $block['metin'] === '' ? null : $block;
        }

        return $parts->isEmpty() ? null : $block;
    }

    /** Sitedeki gerçek sayı; henüz hiç yoksa satır görünmez */
    private static function count(string $kind, ?string $written): ?string
    {
        $count = match ($kind) {
            'kitap' => Book::published()->count(),
            'kisi' => Person::listed()->count(),
            'seri' => Series::published()->count(),
            default => null,
        };

        return $count === null ? trim((string) $written) : ($count ? (string) $count : null);
    }

    /** Arama ve özet için bölümün düz yazısı */
    public static function plain(array $data, ?string $locale): string
    {
        return collect([$data, ...array_filter((array) ($data['parcalar'] ?? []), 'is_array')])
            ->flatMap(fn (array $p) => [Blocks::text($p['baslik'] ?? null, $locale), Blocks::text($p['yil'] ?? null, $locale), Blocks::text($p['ad'] ?? null, $locale), Blocks::text($p['metin'] ?? null, $locale)])->filter()->join(' ');
    }

    /**
     * Art arda gelen düğmeler yan yana dizilir
     *
     * @param  Collection<int, array<string, mixed>>  $blocks  Blocks::present() sonucu
     * @return Collection<int, array<string, mixed>>
     */
    public static function joinButtons(Collection $blocks): Collection
    {
        return $blocks->chunkWhile(fn (array $b, int $i, Collection $chunk) => $b['tur'] === 'dugme' && $chunk->last()['tur'] === 'dugme')
            ->map(fn (Collection $chunk) => $chunk->first()['tur'] === 'dugme' ? ['tur' => 'dugmeler', 'liste' => $chunk->values()] : $chunk->first())->values();
    }

    /** Açılan kitabın içinden yükselen kapaklar: en yeni kitaplar @return Collection<int, Book> */
    public static function covers(): Collection
    {
        return Book::published()->newest()->with(Book::CARD)->limit(self::COVERS * 3)->get()->filter(fn (Book $b) => $b->edition()?->front)->take(self::COVERS)->values();
    }

    /** Google açıklaması boşsa sayfanın ilk cümleleri; tanıtım bölümlerinin yazıları karışmaz */
    public static function summary(Page $page): string
    {
        return Blocks::plain(array_filter((array) $page->body, fn ($b) => ! isset(self::BLOCKS[$b['type'] ?? ''])));
    }

    public static function is(Page $page): bool
    {
        return $page->legal === self::LOOK;
    }
}

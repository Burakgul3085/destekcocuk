<?php

namespace App\Support;

use App\Models\Media;
use App\Models\MenuItem;
use Illuminate\Support\Collection;

/** Üst menü, alt menü ve en alttaki bağlantılar. Gittiği yer yayında değilse bağlantı sitede görünmez. */
class Menus
{
    public const SOCIAL = ['instagram' => 'Instagram', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'x' => 'X', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'spotify' => 'Spotify'];

    /** Yan yana duran bağlantılar aynı simgeyi taşımasın */
    private const ICONS = ['sayfa:bulk' => 'kamyon', 'sayfa:contact' => 'telefon'];

    /** @return list<array{ad: string, simge: string, baslik: string, adres: string, dis: bool, acik: bool}> */
    public static function items(string $place): array
    {
        $items = PageCache::remember("menu.{$place}.".app()->getLocale(), fn () => MenuItem::where('place', $place)->where('is_visible', true)->orderBy('sort')->orderBy('id')->get()
            ->map(fn (MenuItem $item) => ($link = Links::resolve($item->target, $item->url)) ? ['ad' => $item->localized('label') ?: $link['ad'], 'simge' => self::ICONS[$item->target] ?? Links::icon($item->target), 'baslik' => $item->headingKey()] + $link : null)->filter()->values()->all());

        $here = '/'.trim(request()->path(), '/');

        return array_map(fn ($item) => $item + ['acik' => ! $item['dis'] && $item['adres'] !== '/' && $item['adres'] !== '/en' && ! str_contains($item['adres'], '?') && ($here === $item['adres'] || str_starts_with($here, $item['adres'].'/'))], $items);
    }

    /** @return list<array{tur: string, ad: string, adres: string}> */
    public static function social(): array
    {
        return collect(Settings::get('footer.social'))->filter(fn ($s) => isset(self::SOCIAL[$s['tur'] ?? '']) && filled($s['adres'] ?? null))
            ->map(fn ($s) => ['tur' => $s['tur'], 'ad' => self::SOCIAL[$s['tur']], 'adres' => $s['adres']])->values()->all();
    }

    /** @return Collection<int, array{ad: string, adres: ?string, logo: ?Media}> */
    public static function brands(): Collection
    {
        $brands = collect(Settings::get('footer.brands'))->filter(fn ($b) => filled($b['ad'] ?? null));
        $media = $brands->isEmpty() ? collect() : Media::findMany($brands->pluck('media_id')->filter())->keyBy('id');

        return $brands->map(fn ($b) => ['ad' => $b['ad'], 'adres' => $b['adres'] ?? null, 'logo' => $media[$b['media_id'] ?? 0] ?? null])->values();
    }
}

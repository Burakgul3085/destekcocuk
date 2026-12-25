<?php

namespace App\Support;

use App\Models\Media;
use App\Models\SceneVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ana sayfadaki açılan kitap sahnesi. Panelde kaydedilen her hâl bir sürümdür; hiç kaydedilmemişse resources/sahne/varsayilan.json görünür.
 * Görseller "hazir:agac1" (siteyle gelen kâğıt parçalar) ya da "medya:12" (yüklenen) olarak saklanır.
 */
class Scene
{
    public const MAX_PAGES = 8;

    public const MAX_PIECES = 45;

    /** Yandaki sahne düğmelerinde seçilebilen simgeler */
    public const ICONS = ['ordek' => 'Ördek', 'agac' => 'Ağaç', 'dalga' => 'Dalga', 'kitap' => 'Kitap', 'yildiz' => 'Yıldız', 'ay' => 'Ay', 'gunes' => 'Güneş', 'kalp' => 'Kalp'];

    private const KEEP = 20;

    /** Ekran oranına göre üç kadraj, kitabın kapalı ve açık hâli */
    public const POSTERS = ['genis-kapali', 'genis-acik', 'orta-kapali', 'orta-acik', 'dik-kapali', 'dik-acik'];

    private const COLORS = ['ust', 'orta', 'alt', 'sis', 'yer', 'isik', 'gok', 'golge', 'parlama', 'toz'];

    /** Parçanın sayısal ayarları: en az, en çok */
    private const NUMBERS = [
        'x' => [-20, 20], 'z' => [-16, 4], 'w' => [.1, 12], 'y' => [-1, 12], 'sway' => [0, .3], 'drift' => [0, 1.5], 'slide' => [-1, 1], 'bob' => [0, .5], 'spin' => [-1, 1],
        'hava' => [0, 3], 'isil' => [0, 5], 'hs' => [.2, 1], 'stemTop' => [0, 1],
    ];

    /** @return array<string, array{ad: string, grup: string, w: int, h: int, tabela?: list<float>}> */
    public static function library(): array
    {
        return once(fn () => json_decode(file_get_contents(resource_path('sahne/gorseller.json')), true));
    }

    public static function data(): array
    {
        return self::current()?->data ?? json_decode(file_get_contents(resource_path('sahne/varsayilan.json')), true);
    }

    public static function current(): ?SceneVersion
    {
        return SceneVersion::latest('id')->first();
    }

    /** Sitedeki sahne: adresler, yazılar ve bağlantılar hazır. Kapalıysa ya da görünen sayfası yoksa null. */
    public static function present(): ?array
    {
        return PageCache::remember('sahne.'.app()->getLocale(), function () {
            $data = self::data();
            $pages = array_values(array_filter($data['sayfalar'], fn ($p) => ! $p['gizli']));

            return $data['acik'] && $pages ? ['kapak' => self::cover($data['kapak']), 'ordek' => $data['ordek'], 'toz' => $data['toz'], 'ilk' => self::posters(), 'sayfalar' => self::pages($pages)] : null;
        });
    }

    /** @param list<array<string, mixed>> $pages */
    public static function pages(array $pages): array
    {
        $numbers = array_flip(array_column($pages, 'id'));

        return array_map(function (array $page) use ($numbers, $pages) {
            $buttons = array_map(function (array $b) use ($numbers, $pages) {
                [$type, $id] = explode(':', (string) $b['hedef'], 2) + [1 => ''];
                $link = $type === 'sahne' ? (isset($numbers[$id]) ? ['git' => $numbers[$id], 'ad' => ''] : null) : Links::resolve($b['hedef'], $b['adres'] ?? null);

                $icon = isset($link['git']) ? ($pages[$link['git']]['yaslar'] ? 'yas' : self::icon($pages[$link['git']])) : Links::icon($b['hedef']);

                return $link ? $link + ['stil' => $b['stil'] ?? 'ana', 'yazi' => self::text($b['yazi']) ?: $link['ad'], 'ikon' => $icon] : null;
            }, $page['dugmeler']);
            $pieces = self::pieces($page['parcalar']);

            return [
                'id' => $page['id'], 'ad' => self::text($page['ad']), 'simge' => self::icon($page), 'baslik' => self::text($page['baslik']), 'metin' => self::text($page['metin']), 'dugmeler' => array_values(array_filter($buttons, fn ($b) => $b && filled($b['yazi']))),
                'yaslar' => $page['yaslar'] ? self::ages($pieces) : [],
                'gece' => $page['gece'], 'koyu' => $page['koyu'], 'renk' => $page['renk'], 'ordek' => $page['ordek'],
                'baski' => self::picture($page['baski'])['u'] ?? null, 'dal' => self::picture($page['dal'])['u'] ?? null,
                'parcalar' => $pieces, 'cevre' => self::pieces($page['cevre']),
            ];
        }, $pages);
    }

    /** Yaş kartları: sahnede o yaşa giden ağaç varsa kartta da aynısı durur, yoksa hazır ağaçlar sırayla */
    private static function ages(array $pieces): array
    {
        $trees = array_column(array_filter($pieces, fn ($p) => isset($p['href'], $p['tabela'])), 'u', 'href');
        $ages = Catalog::options()['yas'];

        return array_map(function ($slug, $label, $i) use ($trees) {
            $url = route(app()->getLocale().'.books.index', ['yas' => $slug], false);

            return ['ad' => $label, 'adres' => $url, 'agac' => $trees[$url] ?? '/gorsel/sahne/yas'.($i % 4 + 1).'.webp'];
        }, array_keys($ages), $ages, array_keys(array_values($ages)));
    }

    /** Sahne sayfasının simgesi: panelde seçilen, seçilmediyse zemine uyan */
    private static function icon(array $page): string
    {
        return $page['simge'] ?? ['hazir:zemin-golet' => 'ordek', 'hazir:zemin-orman' => 'agac', 'hazir:zemin-deniz' => 'dalga'][$page['baski']] ?? 'kitap';
    }

    private static function pieces(array $pieces): array
    {
        return array_values(array_filter(array_map(function (array $piece) {
            $picture = self::picture($piece['g']);
            $link = isset($piece['hedef']) ? Links::resolve($piece['hedef'], $piece['adres'] ?? null) : null;
            if (! $picture || (! $link && str_starts_with($piece['hedef'] ?? '', 'yas-sira:'))) {
                return null; // görseli silinen ya da yaş grubu kalmayan tabelalı ağaç çizilmez
            }
            $label = self::text($piece['yazi'] ?? null) ?: ($picture['tabela'] ?? null ? ($link['ad'] ?? '') : '');

            return array_diff_key($piece, ['g' => 0, 'hedef' => 0, 'adres' => 0, 'yazi' => 0]) + ['g' => $piece['g'], 'u' => $picture['u'], 'r' => $picture['r']]
                + array_filter(['tabela' => $picture['tabela'] ?? null, 'yazi' => $label, 'href' => $link['adres'] ?? null, 'ad' => $link['ad'] ?? null, 'dis' => $link['dis'] ?? null]);
        }, $pieces)));
    }

    /** @return array{u: string, r: float, tabela?: list<float>}|null Adresi ve boy/en oranı; görsel eldeyse verilir, yeniden sorulmaz */
    public static function picture(?string $name, ?Media $media = null): ?array
    {
        [$type, $key] = explode(':', (string) $name, 2) + [1 => ''];

        if ($type === 'hazir' && ($p = self::library()[$key] ?? null)) {
            return ['u' => "/gorsel/sahne/{$key}.webp", 'r' => round($p['h'] / $p['w'], 4)] + (isset($p['tabela']) ? ['tabela' => $p['tabela']] : []);
        }
        $media = $type === 'medya' ? $media ?? Media::find((int) $key) : null;

        return $media?->width && $media->height ? ['u' => parse_url($media->url(960), PHP_URL_PATH), 'r' => round($media->height / $media->width, 4)] : null;
    }

    private static function cover(?string $name): string
    {
        return self::picture($name)['u'] ?? '/gorsel/sahne/sahnekapak.webp';
    }

    /** @return array<string, string> */
    public static function posters(): array
    {
        $folder = self::current()?->folder;

        return collect(self::POSTERS)->mapWithKeys(fn ($name) => [$name => $folder ? parse_url(Storage::disk(MediaStore::DISK)->url("sahne/{$folder}/{$name}.webp"), PHP_URL_PATH) : "/gorsel/sahne/ilk-{$name}.webp"])->all();
    }

    /** @param array<string, mixed> $data @param array<string, string> $posters kadraj => yüklenen dosyanın yolu */
    public static function save(array $data, array $posters): SceneVersion
    {
        $clean = self::validate($data);
        if (array_diff(self::POSTERS, array_keys($posters))) {
            self::fail('Sahnenin ilk karesi hazırlanamadı. Sayfayı yenileyip yeniden deneyin.');
        }

        $old = self::data();
        $folder = (string) Str::ulid();
        foreach (self::POSTERS as $name) {
            $image = MediaStore::decode((string) file_get_contents($posters[$name]), 2600);
            if (! Storage::disk(MediaStore::DISK)->put("sahne/{$folder}/{$name}.webp", (string) $image->toWebp(82))) {
                self::fail('Sahne kaydedilemedi. Sunucuda yer kalmamış olabilir.');
            }
        }

        $titles = fn (array $d) => collect($d['sayfalar'])->map(fn ($p) => $p['ad']['tr'].($p['gizli'] ? ' (gizli)' : '').', '.count($p['parcalar']) + count($p['cevre']).' parça')->join(' / ');

        return self::store($clean, $folder, 'ana sayfa sahnesini güncelledi', [
            ...Activity::compare('Sahne', $old['acik'], $clean['acik']),
            ...Activity::compare('Sayfalar', $titles($old), $titles($clean)),
            ...collect($clean['sayfalar'])->flatMap(function ($p) use ($old) {
                $before = collect($old['sayfalar'])->firstWhere('id', $p['id']);

                return $before ? [...Activity::compare("{$p['ad']['tr']}: başlık", $before['baslik'], $p['baslik']), ...Activity::compare("{$p['ad']['tr']}: açıklama", $before['metin'], $p['metin'])] : [];
            })->all(),
        ]);
    }

    public static function restore(SceneVersion $version): void
    {
        self::store($version->data, $version->folder, "ana sayfa sahnesini {$version->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i')} tarihli hâline döndürdü");
    }

    /** Siteyle gelen hazır sahne */
    public static function restoreDefault(): void
    {
        self::store(json_decode(file_get_contents(resource_path('sahne/varsayilan.json')), true), null, 'ana sayfa sahnesini siteyle gelen hâline döndürdü');
    }

    private static function store(array $data, ?string $folder, string $what, array $changes = []): SceneVersion
    {
        $version = DB::transaction(function () use ($data, $folder, $what, $changes) {
            $version = SceneVersion::create(['data' => $data, 'folder' => $folder, 'user_id' => auth()->id(), 'user_name' => auth()->user()?->name]);
            Activity::write('updated', $what, changes: $changes);

            return $version;
        });

        foreach (SceneVersion::latest('id')->skip(self::KEEP)->take(50)->get() as $old) {
            $old->delete();
            if ($old->folder && ! SceneVersion::where('folder', $old->folder)->exists()) {
                Storage::disk(MediaStore::DISK)->deleteDirectory("sahne/{$old->folder}");
            }
        }

        return $version;
    }

    /** Tarayıcıdan gelen sahne olduğu gibi saklanmaz: yalnız tanınan alanlar, sınırları içinde alınır */
    public static function validate(array $in): array
    {
        $pages = is_array($in['sayfalar'] ?? null) ? array_values($in['sayfalar']) : [];
        if (! $pages || count($pages) > self::MAX_PAGES) {
            self::fail('Sahnede 1 ile '.self::MAX_PAGES.' arası sayfa olmalı.');
        }
        if (! array_filter($pages, fn ($p) => empty($p['gizli'])) && ! empty($in['acik'])) {
            self::fail('En az bir sayfa görünür olmalı. Sahneyi tamamen kaldırmak için üstteki “Sahne açık” düğmesini kapatın.');
        }

        $ids = array_map(fn ($p) => (int) ($p['id'] ?? 0), $pages);
        if (min($ids) < 1 || count(array_unique($ids)) !== count($ids)) {
            self::fail('Sayfa numaraları karışmış. Sayfayı yenileyip yeniden deneyin.');
        }

        return [
            'acik' => ! empty($in['acik']), 'ordek' => ! empty($in['ordek']), 'toz' => ! empty($in['toz']),
            'kapak' => self::pictureName($in['kapak'] ?? null, 'Kitabın kapağı', true),
            'sayfalar' => array_map(fn ($p, $i) => self::validatePage((array) $p, $i + 1, $ids), $pages, array_keys($pages)),
        ];
    }

    private static function validatePage(array $p, int $no, array $ids): array
    {
        $where = "{$no}. sayfa";
        $title = self::locales($p['baslik'] ?? null, 120, "{$where}: başlık");
        $name = self::locales($p['ad'] ?? null, 24, "{$where}: kısa ad");
        if (blank($title['tr']) || blank($name['tr'])) {
            self::fail("{$where}: Türkçe başlık ve kısa ad boş olamaz.");
        }

        $colors = (array) ($p['renk'] ?? []);
        $color = fn ($v) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtoupper($v) : self::fail("{$where}: renklerden biri geçersiz.");
        $list = fn ($v, int $count) => is_array($v) && count($v) === $count ? array_map($color, array_values($v)) : self::fail("{$where}: renklerden biri eksik.");
        $palette = ['halka' => $list($colors['halka'] ?? null, 6), 'tepe' => $list($colors['tepe'] ?? null, 4), 'guc' => self::number($colors['guc'] ?? 2.5, .2, 5), 'dolgu' => self::number($colors['dolgu'] ?? 1.7, .2, 4)];
        foreach (self::COLORS as $key) {
            $palette[$key] = $color($colors[$key] ?? null);
        }

        $buttons = array_values((array) ($p['dugmeler'] ?? []));
        if (count($buttons) > 3) {
            self::fail("{$where}: en fazla 3 düğme eklenebilir.");
        }
        $duck = (array) ($p['ordek'] ?? []);

        return [
            'id' => (int) $p['id'], 'gizli' => ! empty($p['gizli']), 'ad' => $name, 'simge' => is_string($p['simge'] ?? null) && isset(self::ICONS[$p['simge']]) ? $p['simge'] : null, 'baslik' => $title, 'metin' => self::locales($p['metin'] ?? null, 240, "{$where}: açıklama"),
            'dugmeler' => array_map(function ($b) use ($where, $ids) {
                $target = (string) ($b['hedef'] ?? '');
                $ok = str_starts_with($target, 'sahne:') ? in_array((int) substr($target, 6), $ids, true) : true;

                return ['yazi' => self::locales($b['yazi'] ?? null, 40, "{$where}: düğme yazısı"), 'stil' => ($b['stil'] ?? '') === 'acik' ? 'acik' : 'ana']
                    + ($ok && str_starts_with($target, 'sahne:') ? ['hedef' => $target] : self::target($b, "{$where}: düğme"));
            }, $buttons),
            'yaslar' => ! empty($p['yaslar']), 'gece' => ! empty($p['gece']), 'koyu' => ! empty($p['koyu']),
            'baski' => self::pictureName($p['baski'] ?? null, "{$where}: zemin görseli"), 'dal' => self::pictureName($p['dal'] ?? null, "{$where}: öndeki dal", true), 'renk' => $palette,
            'ordek' => ['acik' => ! empty($duck['acik']), 'x' => self::number($duck['x'] ?? 0, -3.3, 3.3), 'y' => self::number($duck['y'] ?? 0, 0, 3), 'z' => self::number($duck['z'] ?? 0, -2, 2.2), 's' => self::number($duck['s'] ?? .5, .15, 1.2), 'don' => self::number($duck['don'] ?? .6, -3.2, 3.2), 'yuz' => ! empty($duck['yuz'])],
            'parcalar' => self::validatePieces($p['parcalar'] ?? [], "{$where}: kitabın üstündeki parçalar"), 'cevre' => self::validatePieces($p['cevre'] ?? [], "{$where}: çevredeki parçalar"),
        ];
    }

    private static function validatePieces(mixed $pieces, string $where): array
    {
        $pieces = array_values((array) $pieces);
        if (count($pieces) > self::MAX_PIECES) {
            self::fail("{$where}: en fazla ".self::MAX_PIECES.' parça olabilir. Fazlası telefonları yavaşlatır.');
        }

        return array_map(function ($piece) use ($where) {
            $piece = (array) $piece;
            $out = ['g' => self::pictureName($piece['g'] ?? null, $where)];
            foreach (self::NUMBERS as $key => [$min, $max]) {
                if (isset($piece[$key]) && ($value = self::number($piece[$key], $min, $max)) != 0 || in_array($key, ['x', 'z', 'w'], true)) {
                    $out[$key] = $value ?? self::number($piece[$key] ?? 1, $min, $max);
                } elseif ($key === 'hava' && isset($piece[$key])) {
                    $out[$key] = 0; // 0: gökte duran parça
                }
                unset($value);
            }
            foreach (['stem', 'flip', 'fener'] as $key) {
                if (! empty($piece[$key])) {
                    $out[$key] = true;
                }
            }
            if (filled($piece['hedef'] ?? null)) {
                $out += self::target($piece, $where);
            }
            $label = self::locales($piece['yazi'] ?? null, 24, $where);

            return $out + (filled($label['tr']) ? ['yazi' => $label] : []);
        }, $pieces);
    }

    private static function target(array $in, string $where): array
    {
        $target = (string) ($in['hedef'] ?? '');
        $url = trim((string) ($in['adres'] ?? ''));
        if ($target === 'adres' && ! preg_match(Links::URL_PATTERN, $url)) {
            self::fail("{$where}: adres https:// ya da / ile başlamalı.");
        }
        if (blank($target) || Links::name($target, $url) === null) {
            self::fail("{$where}: gideceği yeri seçin.");
        }

        return ['hedef' => $target] + ($target === 'adres' ? ['adres' => Str::limit($url, 500, '')] : []);
    }

    private static function pictureName(mixed $name, string $where, bool $optional = false): ?string
    {
        if ($optional && blank($name)) {
            return null;
        }

        return is_string($name) && self::picture($name) ? $name : self::fail("{$where}: görsel bulunamadı. Silinmiş olabilir, yeniden seçin.");
    }

    private static function locales(mixed $value, int $max, string $where): array
    {
        return collect(['tr', 'en'])->mapWithKeys(function ($code) use ($value, $max, $where) {
            $text = is_array($value) && is_string($value[$code] ?? null) ? trim($value[$code]) : '';
            if (mb_strlen($text) > $max) {
                self::fail("{$where} en fazla {$max} harf olabilir.");
            }

            return [$code => $text === '' ? null : $text];
        })->all();
    }

    private static function number(mixed $value, float $min, float $max): float
    {
        return is_numeric($value) && is_finite((float) $value) ? round(max($min, min($max, (float) $value)), 4) : max($min, min($max, 0));
    }

    private static function text(mixed $value): string
    {
        return (string) (((array) $value)[app()->getLocale()] ?? null ?: ((array) $value)['tr'] ?? '');
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['sahne' => $message]);
    }
}

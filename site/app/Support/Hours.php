<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Panelden gün gün girilen çalışma saatleri ve kapalı günler.
 * Sayfalar hazır kopyadan sunulduğu için "şu an açığız" bilgisini tarayıcı hesaplar; burası yalnız veriyi hazırlar.
 */
class Hours
{
    private const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /** Panelde seçilebilen saatler, on beş dakika arayla @return array<string, string> */
    public static function times(): array
    {
        return collect(range(0, 95))->mapWithKeys(fn ($i) => [$t = sprintf('%02d:%02d', intdiv($i, 4), $i % 4 * 15) => str_replace(':', '.', $t)])->all();
    }

    public static function day(int $day, ?string $locale = null): string
    {
        return Carbon::create(2024, 1, $day)->locale($locale ?? app()->getLocale())->isoFormat('dddd'); // 1 Ocak 2024 pazartesi
    }

    /** İşlem günlüğü için: "Pazartesi 09:00–18:00" @return list<string> */
    public static function lines(array $week): array
    {
        return collect($week)->sortKeys()->filter(fn ($d) => $d['acik'] ?? false)->map(fn ($d, $day) => self::day((int) $day, 'tr').' '.($d['ac'] ?? '').'–'.($d['kapa'] ?? ''))->values()->all();
    }

    /** Açık günler: 1 pazartesi, 7 pazar @return array<int, array{0: string, 1: string}> */
    public static function week(): array
    {
        return collect((array) Settings::get('contact.week'))->filter(fn ($d, $day) => $day >= 1 && $day <= 7 && ($d['acik'] ?? false)
            && preg_match(self::TIME, (string) ($d['ac'] ?? '')) && preg_match(self::TIME, (string) ($d['kapa'] ?? '')) && $d['ac'] < $d['kapa'])
            ->map(fn ($d) => [$d['ac'], $d['kapa']])->sortKeys()->all();
    }

    /** Bugün ve sonrasındaki kapalı günler @return list<array{0: string, 1: string, 2: string}> */
    public static function closed(): array
    {
        return collect((array) Settings::get('contact.closed'))->filter(fn ($k) => filled($k['tarih'] ?? null))
            ->map(fn ($k) => [substr($k['tarih'], 0, 10), substr(($k['bitis'] ?? null) ?: $k['tarih'], 0, 10), FormFields::text($k['ad'] ?? null)])
            ->filter(fn ($k) => $k[1] >= today()->toDateString())->sortBy(0)->values()->all();
    }

    /** Aynı saatte açık olan art arda günler tek satır: "Hafta içi 09.00 – 18.00" */
    public static function text(): string
    {
        $groups = [];
        foreach (self::week() as $day => $time) {
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last][1] === $day - 1 && $groups[$last][2] === $time) {
                $groups[$last][1] = $day;
            } else {
                $groups[] = [$day, $day, $time];
            }
        }
        $clock = fn (string $t) => app()->getLocale() === 'en' ? $t : str_replace(':', '.', $t);

        return collect($groups)->map(fn ($g) => match ([$g[0], $g[1]]) {
            [1, 7] => t('iletisim.her_gun'), [1, 5] => t('iletisim.hafta_ici'), [6, 7] => t('iletisim.hafta_sonu'),
            default => $g[0] === $g[1] ? self::day($g[0]) : self::day($g[0]).' – '.self::day($g[1]),
        }." {$clock($g[2][0])} – {$clock($g[2][1])}")->join("\n");
    }

    /** Tarayıcının açık mı kapalı mı olduğunu hesaplayacağı veri; günler girilmediyse yok @return array{gunler: array<int, array{0: string, 1: string}>, kapali: list<array{0: string, 1: string, 2: string}>}|null */
    public static function data(): ?array
    {
        return ($week = self::week()) ? ['gunler' => $week, 'kapali' => self::closed()] : null;
    }
}

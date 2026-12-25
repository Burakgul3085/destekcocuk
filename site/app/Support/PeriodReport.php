<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Seçilen tarih aralığını özetleyen raporların ortak parçası */
abstract class PeriodReport
{
    /** Bundan uzun aralık gün gün değil ay ay gösterilir */
    private const DAILY_LIMIT = 92;

    final public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    /** Bozuk ya da ters tarih gelse de çalışan bir aralık kurar; tarih verilmezse son 30 gün */
    public static function between(?string $from, ?string $to): static
    {
        $date = fn (?string $value) => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', (string) $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? CarbonImmutable::parse($value) : null;
        $today = CarbonImmutable::today();
        $to = min($date($to) ?? $today, $today);
        $from = max($date($from) ?? $to->subDays(29), CarbonImmutable::create(2020));

        return $from->gt($to) ? new static($to, $from->min($today)) : new static($from, $to);
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function daily(): bool
    {
        return $this->days() <= self::DAILY_LIMIT;
    }

    /** Hemen öncesindeki aynı uzunluktaki dönem */
    public function previous(): static
    {
        return new static($this->from->subDays($this->days()), $this->from->subDay());
    }

    /**
     * Sayısı olmayan günler (aylar) de sıfırla yer alır.
     *
     * @param  iterable<string, int>  $counts  "2026-12-20" ya da "2026-12" => sayı
     * @return Collection<int, array{ad: string, kisa: string, tarih: CarbonImmutable, sayi: int}>
     */
    protected function fill(iterable $counts): Collection
    {
        $counts = collect($counts);
        $daily = $this->daily();
        $out = collect();

        for ($day = $daily ? $this->from : $this->from->startOfMonth(); $day->lte($this->to); $day = $daily ? $day->addDay() : $day->addMonth()) {
            $out->push(['ad' => $day->locale('tr')->isoFormat($daily ? 'D MMMM YYYY, dddd' : 'MMMM YYYY'), 'kisa' => $day->locale('tr')->isoFormat($daily ? 'D MMM' : 'MMM YY'), 'tarih' => $day, 'sayi' => (int) ($counts[$day->format($daily ? 'Y-m-d' : 'Y-m')] ?? 0)]);
        }

        return $out;
    }
}

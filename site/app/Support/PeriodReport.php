<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Seçilen tarih aralığını özetleyen raporların ortak parçası */
abstract class PeriodReport
{
    /** Bu sayının altında yüzdeler bir iki kişiyle çok oynar; kesin konuşulmaz */
    public const ENOUGH = 30;

    public const DAYS = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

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

    /** @return list<list<int>> 7 gün (pazartesi ilk) × 24 saat */
    abstract public function hours(): array;

    /** @return Collection<int, array{ad: string, sayi: int, kez: int, ortalama: float}> */
    abstract public function weekdays(): Collection;

    /** @return list<array{tur: string, baslik: string, metin: string}> */
    abstract public function findings(): array;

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

    /**
     * Aralıkta beş pazartesi ama dört salı olabilir; günler ortalamayla karşılaştırılır.
     *
     * @param  array<int, int>  $counts  0 pazartesi … 6 pazar => sayı
     * @return Collection<int, array{ad: string, sayi: int, kez: int, ortalama: float}>
     */
    protected function averages(array $counts): Collection
    {
        $first = $this->from->dayOfWeekIso - 1;

        return collect(self::DAYS)->map(function ($name, $day) use ($first, $counts) {
            $times = intdiv($this->days(), 7) + (($day - $first + 7) % 7 < $this->days() % 7 ? 1 : 0);

            return ['ad' => $name, 'sayi' => $n = (int) ($counts[$day] ?? 0), 'kez' => $times, 'ortalama' => $times ? round($n / $times, 2) : 0.0];
        });
    }

    /** En yoğun üç saatin başlangıcı @param list<list<int>> $grid 7 gün × 24 saat */
    protected static function busiest(array $grid): int
    {
        $hours = array_map(fn ($h) => array_sum(array_column($grid, $h)), range(0, 23));

        return (int) collect(range(0, 21))->sortByDesc(fn ($h) => $hours[$h] + $hours[$h + 1] + $hours[$h + 2])->first();
    }

    /** @param Collection<string, int> $rows çoktan aza @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    protected function shares(Collection $rows, int $limit): Collection
    {
        $total = max(1, $rows->sum());
        if ($rows->count() > $limit) {
            $rest = $rows->skip($limit - 1)->sum() + ($rows->take($limit - 1)['Diğer'] ?? 0);
            $rows = $rows->take($limit - 1)->forget('Diğer')->put('Diğer', $rest);
        }

        return $rows->map(fn ($n, $name) => ['ad' => (string) $name, 'sayi' => $n, 'pay' => round($n / $total * 100, 1)])->values();
    }
}

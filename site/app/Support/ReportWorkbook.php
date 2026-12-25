<?php

namespace App\Support;

use App\Support\Excel\Sheet;
use App\Support\Excel\Workbook;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Raporların Excel dosyalarında ortak olan görünüm: kapak, kartlar, yorumlar, grafikler, dağılım tabloları, gün ve saat */
abstract class ReportWorkbook
{
    /** Sayılan şey: Tıklama, Ziyaretçi */
    protected const UNIT = '';

    protected const TEAL = '1A7FA3';

    protected const DEEP = '0D4B63';

    protected const PALE = 'EEF3F6';

    protected const LINE = 'D9E0E6';

    protected const SOFT = '55606F';

    /** Dilimlerin üstünde beyaz yazı okunsun diye ekrandakilerden biraz koyu */
    protected const SLICES = ['1A7FA3', 'D9581A', '6A4CE2', 'A86E00', 'C04A80', '6B7787'];

    protected const HEAD = ['b' => true, 'color' => 'FFFFFF', 'bg' => self::DEEP, 'wrap' => true, 'size' => 11];

    protected const RIGHT = self::HEAD + ['al' => 'right'];

    /** Süzgeç oku sayının başlığını örtmesin */
    protected const FILTERED = self::RIGHT + ['indent' => 2];

    protected Workbook $book;

    /** @var array<string, array{0: string|array<int, mixed>, 1: ?list<string>, 2: string, 3: list<int>}> grafiklerin okuyacağı yerler: ad hücreleri, adlar, sayı hücreleri, sayılar */
    protected array $ranges = [];

    /** @var array<int, int> yan yana iki tablonun ortak satır yüksekliği; uzun ad hangisindeyse o belirler */
    private array $tall = [];

    public function __construct(private readonly PeriodReport $period) {}

    abstract public function save(string $path): void;

    /** Dosyayı başlatır, ilk sayfayı döndürür */
    protected function open(string $title): Sheet
    {
        $this->book = new Workbook($title, (string) config('app.name'));

        return $this->book->sheet('Özet', [2, ...array_fill(0, 12, 12.5), 2], self::DEEP, false, true);
    }

    protected function cover(Sheet $s, string $title): void
    {
        $previous = $this->period->previous();
        $band = ['bg' => self::DEEP, 'color' => 'FFFFFF', 'indent' => 1, 'al' => 'left'];
        $s->height(1, 8);
        $s->area(2, 2, 1, 12, $title, $band + ['b' => true, 'size' => 24])->height(2, 44);
        $s->area(3, 2, 1, 12, $this->day($this->period->from).' – '.$this->day($this->period->to).' ('.$this->period->days().' gün)', $band + ['size' => 13])->height(3, 22);
        $s->area(4, 2, 1, 12, 'Karşılaştırılan önceki dönem: '.$this->day($previous->from).' – '.$this->day($previous->to).'. Hazırlanma: '.$this->day(now()).' '.now()->format('H.i'), ['color' => 'DFF0F6'] + $band + ['size' => 10])->height(4, 22);
        $s->height(5, 10);
    }

    /** @param list<array{0: string, 1: mixed, 2: string, 3: string}> $cards ad, sayı, biçim, not */
    protected function cards(Sheet $s, array $cards): void
    {
        foreach ($cards as $i => [$label, $value, $format, $note]) {
            $card = ['bg' => self::PALE, 'al' => 'center', 'gap' => 'FFFFFF'];
            // İki yandaki beyaz çizgi birleşik hücrenin dış kenarında görünür
            $s->area(6, 2 + $i * 2, 1, 2, $label, $card + ['color' => self::SOFT, 'size' => 10])->area(7, 2 + $i * 2, 1, 2, $value, $card + ['b' => true, 'size' => 22, 'color' => self::DEEP, 'num' => $format])->area(8, 2 + $i * 2, 1, 2, $note, $card + ['color' => self::SOFT, 'size' => 9, 'wrap' => true]);
        }
        $s->height(6, 24)->height(7, 36)->height(8, 28)->height(9, 12);
    }

    /** @return int yazılanların altındaki ilk boş satır */
    protected function findings(Sheet $s, int $row): int
    {
        if ($findings = $this->period->findings()) {
            $this->heading($s, $row++, 2, 12, 'Bu rakamlar ne söylüyor?');
            foreach ($findings as $f) {
                $s->area($row, 2, 1, 5, $f['baslik'], ['b' => true, 'wrap' => true, 'line' => self::LINE])->area($row, 7, 1, 7, $f['metin'], ['wrap' => true, 'color' => self::SOFT, 'line' => self::LINE])->height($row++, 34);
            }
            $s->height($row++, 12);
        }

        return $row;
    }

    /** Bu dönem ve önceki dönem, "gun" ve "once" yerlerinden */
    protected function line(Sheet $s, string $title, int $row): void
    {
        [$axis, , $now, $counts] = $this->ranges['gun'];
        $lines = [['ad' => 'Bu dönem', 'yer' => $now, 'sayilar' => $counts, 'renk' => self::TEAL]];
        if (isset($this->ranges['once'])) {
            array_unshift($lines, ['ad' => 'Önceki dönem', 'yer' => $this->ranges['once'][2], 'sayilar' => $this->ranges['once'][3], 'renk' => 'B4BEC9']);
        }
        $s->chart(['tur' => 'cizgi', 'baslik' => $title, 'adlar' => $axis, 'seriler' => $lines], [$row, 2, $row + 15, 14]);
    }

    /** Yan yana halka grafikleri @param array<string, string> $rings yer adı => başlık */
    protected function rings(Sheet $s, array $rings, int $row): void
    {
        $rings = collect($rings);
        $width = intdiv(12, max(1, $rings->count()));
        foreach ($rings->keys() as $i => $key) {
            [$names, $labels, $where, $values] = $this->ranges[$key];
            $s->chart(['tur' => 'halka', 'baslik' => $rings[$key], 'adlar' => [$names, $labels], 'seriler' => [['ad' => static::UNIT, 'yer' => $where, 'sayilar' => $values, 'renk' => self::TEAL]], 'renkler' => array_slice(self::SLICES, 0, count($values))], [$row, 2 + $i * $width, $row + 15, 2 + ($i + 1) * $width]);
        }
    }

    /** İkişer ikişer yan yana dağılım tabloları @param list<list<array{0: string, 1: string, 2: Collection<int, array<string, mixed>>}>> $blocks @return int altındaki ilk boş satır */
    protected function blocks(Sheet $s, array $blocks): int
    {
        $row = 4;
        foreach ($blocks as $pair) {
            foreach ($pair as $i => [$key, $title, $rows]) {
                $this->block($s, $row, $i * 4 + 1, $key, $title, $rows);
            }
            $row += 3 + max(1, ...array_map(fn ($b) => $b[2]->count(), $pair));
        }

        return $row;
    }

    /** @param Collection<int, array{ad: string, sayi: int, pay: float}> $rows */
    protected function block(Sheet $s, int $row, int $column, string $key, string $title, Collection $rows): void
    {
        $s->row($row, $column, [$title, static::UNIT, 'Payı'], [self::HEAD, self::RIGHT, self::RIGHT], 24);
        if ($rows->isEmpty()) {
            $s->area($row + 1, $column, 1, 3, 'Bu bilgi henüz yok.', ['color' => self::SOFT, 'line' => self::LINE]);

            return;
        }
        foreach ($rows as $i => $r) {
            $c = $this->cell($i);
            $s->row($row + 1 + $i, $column, [$r['ad'], $r['sayi'], $r['pay'] / 100], [$c + ['wrap' => true], $c + ['num' => '#,##0'], $c + ['num' => '0.0%']], $this->tall[$row + 1 + $i] = max($this->tall[$row + 1 + $i] ?? 0, 20 * (int) ceil(mb_strlen($r['ad']) / 32)));
        }
        $last = $row + $rows->count();
        $s->bars(Sheet::range($row + 1, $column + 1, $last, $column + 1), '7DBBD0');
        $take = min($rows->count(), $key === 'yazar' ? 10 : 6);
        $this->ranges[$key] = [$s->ref($row + 1, $column, $row + $take), $rows->take($take)->pluck('ad')->all(), $s->ref($row + 1, $column + 1, $row + $take), $rows->take($take)->pluck('sayi')->all()];
    }

    protected function hours(): void
    {
        $s = $this->book->sheet('Gün ve saat', [14, ...array_fill(0, 24, 6), 10], self::TEAL, true, true);
        $this->title($s, 26, 'Hangi gün, hangi saat?');
        $s->row(4, 1, ['Gün', ...array_map(fn ($h) => sprintf('%02d', $h), range(0, 23)), 'Toplam'], [self::HEAD, ...array_fill(0, 25, self::HEAD + ['al' => 'center'])], 26);
        foreach ($this->period->hours() as $d => $hours) {
            $n = 5 + $d;
            $box = ['al' => 'center', 'num' => '#,##0;;', 'gap' => 'FFFFFF'];
            $s->row($n, 1, [PeriodReport::DAYS[$d], ...$hours, ['f' => "SUM(B{$n}:Y{$n})", 'v' => array_sum($hours)]], [['b' => true], ...array_fill(0, 24, $box), ['b' => true, 'al' => 'center', 'num' => '#,##0', 'bg' => self::PALE]], 24);
        }
        $sums = array_map(fn ($h) => array_sum(array_column($this->period->hours(), $h)), range(0, 23));
        $s->row(12, 1, ['Toplam', ...array_map(fn ($n, $h) => ['f' => 'SUM('.Sheet::letter($h + 2).'5:'.Sheet::letter($h + 2).'11)', 'v' => $n], $sums, range(0, 23)), ['f' => 'SUM(Z5:Z11)', 'v' => array_sum($sums)]], ['b' => true, 'bg' => self::PALE, 'al' => 'center', 'num' => '#,##0'], 24);
        $s->heat('B5:Y11', self::PALE, self::TEAL);

        $s->area(14, 1, 1, 4, 'Haftanın günü', self::HEAD)->area(14, 5, 1, 3, 'Toplam', self::RIGHT)->area(14, 8, 1, 3, 'Kaç gün', self::RIGHT)->area(14, 11, 1, 4, 'Günlük ortalama', self::RIGHT)->height(14, 24);
        $week = $this->period->weekdays();
        foreach ($week as $i => $w) {
            $n = 15 + $i;
            $c = $this->cell($i);
            $s->area($n, 1, 1, 4, $w['ad'], $c)->area($n, 5, 1, 3, $w['sayi'], $c + ['num' => '#,##0'])->area($n, 8, 1, 3, $w['kez'], $c)->area($n, 11, 1, 4, $w['ortalama'], $c + ['num' => '0.00'])->height($n, 21);
        }
        if (array_sum($sums)) {
            $s->chart(['tur' => 'sutun', 'baslik' => 'Haftanın günlerine göre ortalama '.mb_strtolower(static::UNIT), 'bicim' => '0.0', 'adlar' => [$s->ref(15, 1, 21), PeriodReport::DAYS], 'seriler' => [['ad' => 'Günlük ortalama', 'yer' => $s->ref(15, 11, 21), 'sayilar' => $week->pluck('ortalama')->all(), 'renk' => self::TEAL]]], [14, 16, 26, 27]);
            $s->chart(['tur' => 'sutun', 'baslik' => 'Saatlere göre '.mb_strtolower(static::UNIT), 'bicim' => '#,##0;;', 'adlar' => [$s->ref(4, 2, 4, 25), array_map(fn ($h) => sprintf('%02d', $h), range(0, 23))], 'seriler' => [['ad' => static::UNIT, 'yer' => $s->ref(12, 2, 12, 25), 'sayilar' => $sums, 'renk' => self::TEAL]]], [27, 1, 42, 27]);
        }
    }

    /** @param array<string, string> $lines */
    protected function explain(Sheet $s, array $lines): void
    {
        $row = 4;
        foreach ($lines as $name => $text) {
            $s->row($row, 1, [$name, $text], [['b' => true, 'line' => self::LINE, 'val' => 'top'], ['wrap' => true, 'line' => self::LINE, 'val' => 'top']], mb_strlen($text) > 95 ? 36 : 22);
            $row++;
        }
    }

    /** @param array{0: int, 1: int, 2: int, 3: int} $place */
    protected function bar(Sheet $s, string $key, string $title, array $place): void
    {
        if ([$names, $labels, $where, $values] = $this->ranges[$key] ?? null) {
            $s->chart(['tur' => 'cubuk', 'baslik' => $title, 'adlar' => [$names, $labels], 'seriler' => [['ad' => static::UNIT, 'yer' => $where, 'sayilar' => $values, 'renk' => self::TEAL]]], $place);
        }
    }

    protected function title(Sheet $s, int $columns, string $title, ?string $note = null): void
    {
        $s->area(1, 1, 1, $columns, $title, ['b' => true, 'size' => 18, 'color' => self::DEEP])->height(1, 32);
        $s->area(2, 1, 1, $columns, $note ?? $this->day($this->period->from).' – '.$this->day($this->period->to), ['color' => self::SOFT])->height(2, 20)->height(3, 8);
    }

    protected function heading(Sheet $s, int $row, int $column, int $columns, string $text): void
    {
        $s->area($row, $column, 1, $columns, $text, ['b' => true, 'size' => 14, 'color' => self::DEEP, 'line' => self::TEAL])->height($row, 28);
    }

    /** @return array<string, string> okunsun diye satırlar bir açık bir koyu */
    protected function cell(int $i): array
    {
        return ['line' => 'E6EBEF'] + ($i % 2 ? ['bg' => 'F8FAFB'] : []);
    }

    protected function day(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->locale('tr')->isoFormat('D MMMM YYYY');
    }
}

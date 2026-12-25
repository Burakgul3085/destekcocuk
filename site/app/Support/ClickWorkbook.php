<?php

namespace App\Support;

use App\Support\Excel\Sheet;
use App\Support\Excel\Workbook;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Satın Al raporunun Excel dosyası: özet ve grafikler başta, ayrıntılar ayrı sayfalarda */
class ClickWorkbook
{
    /** Tek tek tıklama listesinin sınırı; aşılırsa sayfada yazar */
    public const CLICKS = 20000;

    private const TEAL = '1A7FA3';

    private const DEEP = '0D4B63';

    private const PALE = 'EEF3F6';

    private const LINE = 'D9E0E6';

    private const SOFT = '55606F';

    /** Dilimlerin üstünde beyaz yazı okunsun diye ekrandakilerden biraz koyu */
    private const SLICES = ['1A7FA3', 'D9581A', '6A4CE2', 'A86E00', 'C04A80', '6B7787'];

    private const HEAD = ['b' => true, 'color' => 'FFFFFF', 'bg' => self::DEEP, 'wrap' => true, 'size' => 11];

    private const RIGHT = self::HEAD + ['al' => 'right'];

    /** Süzgeç oku sayının başlığını örtmesin */
    private const FILTERED = self::RIGHT + ['indent' => 2];

    private Workbook $book;

    /** @var array<string, array{0: string|array<int, mixed>, 1: ?list<string>, 2: string, 3: list<int>}> grafiklerin okuyacağı yerler: ad hücreleri, adlar, sayı hücreleri, sayılar */
    private array $ranges = [];

    /** @var array<int, int> yan yana iki tablonun ortak satır yüksekliği; uzun ad hangisindeyse o belirler */
    private array $tall = [];

    public function __construct(private readonly ClickReport $report) {}

    public function save(string $path): void
    {
        $this->book = new Workbook('Satın Al raporu', (string) config('app.name'));
        $summary = $this->book->sheet('Özet', [2, ...array_fill(0, 12, 12.5), 2], self::DEEP, false, true);
        $this->days();
        $this->products();
        $this->splits();
        $this->hours();
        $this->untouched();
        $this->clicks();
        $this->notes();
        $this->summary($summary);
        $this->book->save($path);
    }

    private function summary(Sheet $s): void
    {
        $t = $this->report->totals();
        $funnel = $this->report->funnel();
        $previous = $this->report->previous();
        $band = ['bg' => self::DEEP, 'color' => 'FFFFFF', 'indent' => 1, 'al' => 'left'];
        $s->height(1, 8);
        $s->area(2, 2, 1, 12, 'Satın Al raporu', $band + ['b' => true, 'size' => 24])->height(2, 44);
        $s->area(3, 2, 1, 12, $this->day($this->report->from).' – '.$this->day($this->report->to).' ('.$this->report->days().' gün)', $band + ['size' => 13])->height(3, 22);
        $s->area(4, 2, 1, 12, 'Karşılaştırılan önceki dönem: '.$this->day($previous->from).' – '.$this->day($previous->to).'. Hazırlanma: '.$this->day(now()).' '.now()->format('H.i'), ['color' => 'DFF0F6'] + $band + ['size' => 10])->height(4, 22);
        $s->height(5, 10);

        $diff = $t['toplam'] - $t['onceki'];
        $cards = [
            ['Satın Al tıklaması', $t['toplam'], '#,##0', $diff ? abs($diff).($diff > 0 ? ' fazla' : ' az').', önceki döneme göre' : 'Önceki dönemle aynı'],
            ['Dükkân’a giden kişi', $funnel['basan'] ?? '–', '#,##0', $funnel ? 'Günde bir kez sayılır' : 'Yeni ölçülüyor'],
            ['Ziyaretten tıklamaya', $funnel && $funnel['gelen'] ? $funnel['basan'] / $funnel['gelen'] : '–', '0.0%', $funnel ? 'Gelen kişiden basana' : 'Yeni ölçülüyor'],
            ['Günlük ortalama', $t['toplam'] / $this->report->days(), '0.0', 'Günde tıklama'],
            ['Fiyat toplamı', $t['toplam'] > $t['fiyatsiz'] ? $t['tutar'] : '–', '#,##0" TL"', $t['fiyatsiz'] ? $t['fiyatsiz'].' tıklamanın fiyatı yok' : 'Satış geliri değildir'],
            ['Ön siparişten', $t['onsiparis'], '#,##0', $t['toplam'] ? '%'.round($t['onsiparis'] / $t['toplam'] * 100).' pay' : 'Tıklama yok'],
        ];
        foreach ($cards as $i => [$label, $value, $format, $note]) {
            $card = ['bg' => self::PALE, 'al' => 'center', 'gap' => 'FFFFFF'];
            // İki yandaki beyaz çizgi birleşik hücrenin dış kenarında görünür
            $s->area(6, 2 + $i * 2, 1, 2, $label, $card + ['color' => self::SOFT, 'size' => 10])->area(7, 2 + $i * 2, 1, 2, $value, $card + ['b' => true, 'size' => 22, 'color' => self::DEEP, 'num' => $format])->area(8, 2 + $i * 2, 1, 2, $note, $card + ['color' => self::SOFT, 'size' => 9, 'wrap' => true]);
        }
        $s->height(6, 24)->height(7, 36)->height(8, 28)->height(9, 12);

        $row = 10;
        if ($findings = $this->report->findings()) {
            $this->heading($s, $row++, 2, 12, 'Bu rakamlar ne söylüyor?');
            foreach ($findings as $f) {
                $s->area($row, 2, 1, 5, $f['baslik'], ['b' => true, 'wrap' => true, 'line' => self::LINE])->area($row, 7, 1, 7, $f['metin'], ['wrap' => true, 'color' => self::SOFT, 'line' => self::LINE])->height($row++, 34);
            }
            $s->height($row++, 12);
        }
        if (! $t['toplam']) {
            $s->area($row, 2, 2, 12, 'Bu tarihlerde Satın Al’a basılmamış.', ['al' => 'center', 'size' => 13, 'color' => self::SOFT]);

            return;
        }

        [$axis, , $now, $counts] = $this->ranges['gun'];
        $lines = [['ad' => 'Bu dönem', 'yer' => $now, 'sayilar' => $counts, 'renk' => self::TEAL]];
        if (isset($this->ranges['once'])) {
            array_unshift($lines, ['ad' => 'Önceki dönem', 'yer' => $this->ranges['once'][2], 'sayilar' => $this->ranges['once'][3], 'renk' => 'B4BEC9']);
        }
        $s->chart(['tur' => 'cizgi', 'baslik' => $this->report->daily() ? 'Günlere göre tıklama' : 'Aylara göre tıklama', 'adlar' => $axis, 'seriler' => $lines], [$row, 2, $row + 15, 14]);
        $row += 16;
        $this->bar($s, 'urun', 'En çok tıklanan ürünler', [$row, 2, $row + 18, 8]);
        $this->bar($s, 'yazar', 'En çok ilgi gören yazarlar', [$row, 8, $row + 18, 14]);
        $row += 19;
        // Bilgisi olan ilk üç dağılım; yeni toplanan bilgi henüz yoksa boş grafik konmaz
        $rings = collect(['cihaz' => 'Hangi cihazla?', 'kaynak' => 'Siteye nereden gelmişler?', 'durum' => 'Satışta mı, ön siparişte mi?', 'dil' => 'Hangi dilde?'])->filter(fn ($_, $k) => isset($this->ranges[$k]))->take(3);
        $width = intdiv(12, max(1, $rings->count()));
        foreach ($rings->keys() as $i => $key) {
            [$names, $labels, $where, $values] = $this->ranges[$key];
            $s->chart(['tur' => 'halka', 'baslik' => $rings[$key], 'adlar' => [$names, $labels], 'seriler' => [['ad' => 'Tıklama', 'yer' => $where, 'sayilar' => $values, 'renk' => self::TEAL]], 'renkler' => array_slice(self::SLICES, 0, count($values))], [$row, 2 + $i * $width, $row + 15, 2 + ($i + 1) * $width]);
        }
    }

    private function days(): void
    {
        $daily = $this->report->daily();
        $rows = $this->report->series();
        $visits = (new VisitReport($this->report->from, $this->report->to))->series();
        $before = $daily ? $this->report->previous()->series() : null;
        $s = $this->book->sheet($daily ? 'Günlere göre' : 'Aylara göre', $daily ? [15, 16, 15, 17, 13, 17] : [22, 16, 18], self::TEAL, false);
        $this->title($s, $daily ? 6 : 3, $daily ? 'Günlere göre tıklama' : 'Aylara göre tıklama');
        $s->row(4, 1, $daily ? ['Tarih', 'Gün', 'Tıklama', 'Önceki dönem', 'Fark', 'Site ziyaretçisi'] : ['Ay', 'Tıklama', 'Site ziyaretçisi'], $daily ? [self::HEAD, self::HEAD, ...array_fill(0, 4, self::FILTERED)] : [self::HEAD, self::FILTERED, self::FILTERED], 34);
        $last = 4 + $rows->count();
        foreach ($rows as $i => $r) {
            $n = 5 + $i;
            $cell = $this->cell($i);
            $daily
                ? $s->row($n, 1, [$r['tarih'], $r['tarih']->locale('tr')->isoFormat('dddd'), $r['sayi'], $before[$i]['sayi'], ['f' => "C{$n}-D{$n}", 'v' => $r['sayi'] - $before[$i]['sayi']], $visits[$i]['sayi']], [$cell + ['al' => 'left'], $cell, $cell + ['num' => '#,##0'], $cell + ['num' => '#,##0'], $cell + ['num' => '+#,##0;-#,##0;0'], $cell + ['num' => '#,##0']])
                : $s->row($n, 1, [$r['ad'], $r['sayi'], $visits[$i]['sayi']], [$cell, $cell + ['num' => '#,##0'], $cell + ['num' => '#,##0']]);
        }
        $column = $daily ? 3 : 2;
        $total = fn (int $c, int $sum) => ['f' => 'SUM('.Sheet::range(5, $c, $last, $c).')', 'v' => $sum];
        $sums = [$total($column, $rows->sum('sayi'))];
        if ($daily) {
            array_push($sums, $total(4, $before->sum('sayi')), $total(5, $rows->sum('sayi') - $before->sum('sayi')));
        }
        $s->row($last + 1, 1, [...($daily ? ['Toplam', null] : ['Toplam']), ...$sums, $total($daily ? 6 : 3, $visits->sum('sayi'))], ['b' => true, 'bg' => self::PALE, 'num' => '#,##0'], 24);
        $s->head(4, 1, $daily ? 6 : 3, $last)->bars(Sheet::range(5, $column, $last, $column), '7DBBD0');

        // Eksende uzun gün adı yerine tarih görünsün
        $this->ranges['gun'] = [[$s->ref(5, 1, $last), $daily ? $rows->map(fn ($r) => (int) Sheet::serial($r['tarih']))->all() : $rows->pluck('ad')->all(), $daily ? 'd mmm' : null], null, $s->ref(5, $column, $last), $rows->pluck('sayi')->all()];
        if ($daily) {
            $this->ranges['once'] = [$s->ref(5, 1, $last), [], $s->ref(5, 4, $last), $before->pluck('sayi')->all()];
        }
    }

    private function products(): void
    {
        $rows = $this->report->products()->values();
        $s = $this->book->sheet('Ürünler', [7, 44, 10, 18, 14, 12, 14, 12, 16, 17, 16, 17, 20], self::TEAL);
        $this->title($s, 13, 'Ürünlere göre');
        $s->row(4, 1, ['Sıra', 'Ürün', 'Tür', 'Durum', 'Tıklama', 'Payı', 'Önceki dönem', 'Fark', 'Sayfasına bakan', '100 bakışta tıklama', 'Güncel fiyat', 'Fiyat toplamı', 'Son tıklama'], [...array_fill(0, 4, self::HEAD), ...array_fill(0, 8, self::FILTERED), self::HEAD + ['al' => 'center']], 36);
        $last = 4 + max(1, $rows->count());
        $total = max(1, $rows->sum('sayi'));
        foreach ($rows as $i => $p) {
            $n = 5 + $i;
            $c = $this->cell($i);
            $count = $c + ['num' => '#,##0'];
            $money = $c + ['num' => '#,##0.00" TL"'];
            $s->row($n, 1, [$i + 1, $p['ad'], $p['tur'], $p['durum'], $p['sayi'], $p['sayi'] / $total, $p['onceki'], ['f' => "E{$n}-G{$n}", 'v' => $p['sayi'] - $p['onceki']], $p['silindi'] ? null : $p['bakan'], $p['oran'], $p['fiyat'], $p['tutar'] ?: null, $p['zaman']],
                [$c + ['al' => 'center', 'color' => self::SOFT], $c + ['b' => true, 'wrap' => true], $c, $c, $count, $c + ['num' => '0.0%'], $count, $c + ['num' => '+#,##0;-#,##0;0'], $count, $c + ['num' => '0.0'], $money, $money, $c + ['num' => 'dd.mm.yyyy hh:mm', 'al' => 'center']], mb_strlen($p['ad']) > 42 ? 32 : 21);
        }
        if ($rows->isEmpty()) {
            $s->area(5, 1, 1, 13, 'Bu tarihlerde tıklama yok.', ['color' => self::SOFT, 'al' => 'center']);

            return;
        }
        $sum = fn (string $c, int|float $v) => ['f' => "SUBTOTAL(109,{$c}5:{$c}{$last})", 'v' => $v];
        $foot = ['b' => true, 'bg' => self::PALE, 'num' => '#,##0'];
        $s->row($last + 1, 1, [null, 'Toplam', null, null, $sum('E', $rows->sum('sayi')), $sum('F', 1), $sum('G', $rows->sum('onceki')), $sum('H', $rows->sum('sayi') - $rows->sum('onceki')), null, null, null, $sum('L', $rows->sum('tutar')), null],
            [$foot, $foot, $foot, $foot, $foot, ['num' => '0%'] + $foot, $foot, $foot, $foot, $foot, $foot, ['num' => '#,##0.00" TL"'] + $foot, $foot], 24);
        $s->head(4, 1, 13, $last)->bars("E5:E{$last}", '7DBBD0');
        $end = min($last, 14);
        $this->ranges['urun'] = [$s->ref(5, 2, $end), $rows->take(10)->pluck('ad')->all(), $s->ref(5, 5, $end), $rows->take(10)->pluck('sayi')->all()];
    }

    private function splits(): void
    {
        $s = $this->book->sheet('Dağılımlar', [38, 12, 10, 4, 38, 12, 10], self::TEAL, false);
        $this->title($s, 7, 'Kim, nereden, neyle?');
        $r = $this->report;
        $blocks = [
            [['cihaz', 'Cihaz', $r->split('cihaz', 6)], ['kaynak', 'Siteye geldiği yer', $r->split('kaynak')]],
            [['durum', 'Tıklandığı günkü durum', $r->split('durum')], ['dil', 'Sitenin dili', $r->split('dil')]],
            [['dugme', 'Basılan düğme', $r->split('dugme')], ['tur_urun', 'Kitap mı, set mi?', $r->split('tur')]],
            [['nereden', 'Ürün sayfasından önceki sayfa', $r->cameFrom(40)], ['yazar', 'Yazar', $r->groups('yazar', 40)]],
            [['yas', 'Yaş grubu', $r->groups('yas', 40)], ['tur', 'Kitap türü', $r->groups('tur', 40)]],
            [['seri', 'Seri', $r->groups('seri', 40)], ['kaynaklar', 'Siteye geldiği yer, bütün liste', $r->split('kaynak', 40)]],
        ];
        $row = 4;
        foreach ($blocks as $pair) {
            foreach ($pair as $i => [$key, $title, $rows]) {
                $this->block($s, $row, $i * 4 + 1, $key, $title, $rows);
            }
            $row += 3 + max(1, ...array_map(fn ($b) => $b[2]->count(), $pair));
        }
        $s->area($row, 1, 1, 7, 'Yazar, yaş, tür ve seride bir kitap birden çok satıra yazılabilir; payların toplamı 100’ü geçebilir. Silinen kitaplar ve setler bu dört tabloda yoktur.', ['color' => self::SOFT, 'i' => true, 'wrap' => true, 'size' => 10])->height($row, 32);
    }

    /** @param Collection<int, array{ad: string, sayi: int, pay: float}> $rows */
    private function block(Sheet $s, int $row, int $column, string $key, string $title, Collection $rows): void
    {
        $s->row($row, $column, [$title, 'Tıklama', 'Payı'], [self::HEAD, self::RIGHT, self::RIGHT], 24);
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

    private function hours(): void
    {
        $s = $this->book->sheet('Gün ve saat', [14, ...array_fill(0, 24, 5), 10], self::TEAL, true, true);
        $this->title($s, 26, 'Hangi gün, hangi saat?');
        $s->row(4, 1, ['Gün', ...array_map(fn ($h) => sprintf('%02d', $h), range(0, 23)), 'Toplam'], [self::HEAD, ...array_fill(0, 25, self::HEAD + ['al' => 'center'])], 26);
        foreach ($this->report->hours() as $d => $hours) {
            $n = 5 + $d;
            $box = ['al' => 'center', 'num' => '#,##0;;', 'gap' => 'FFFFFF'];
            $s->row($n, 1, [ClickReport::DAYS[$d], ...$hours, ['f' => "SUM(B{$n}:Y{$n})", 'v' => array_sum($hours)]], [['b' => true], ...array_fill(0, 24, $box), ['b' => true, 'al' => 'center', 'num' => '#,##0', 'bg' => self::PALE]], 24);
        }
        $sums = array_map(fn ($h) => array_sum(array_column($this->report->hours(), $h)), range(0, 23));
        $s->row(12, 1, ['Toplam', ...array_map(fn ($n, $h) => ['f' => 'SUM('.Sheet::letter($h + 2).'5:'.Sheet::letter($h + 2).'11)', 'v' => $n], $sums, range(0, 23)), ['f' => 'SUM(Z5:Z11)', 'v' => array_sum($sums)]], ['b' => true, 'bg' => self::PALE, 'al' => 'center', 'num' => '#,##0'], 24);
        $s->heat('B5:Y11', self::PALE, self::TEAL);

        $s->area(14, 1, 1, 4, 'Haftanın günü', self::HEAD)->area(14, 5, 1, 3, 'Toplam', self::RIGHT)->area(14, 8, 1, 3, 'Kaç gün', self::RIGHT)->area(14, 11, 1, 4, 'Günlük ortalama', self::RIGHT)->height(14, 24);
        $week = $this->report->weekdays();
        foreach ($week as $i => $w) {
            $n = 15 + $i;
            $c = $this->cell($i);
            $s->area($n, 1, 1, 4, $w['ad'], $c)->area($n, 5, 1, 3, $w['sayi'], $c + ['num' => '#,##0'])->area($n, 8, 1, 3, $w['kez'], $c)->area($n, 11, 1, 4, $w['ortalama'], $c + ['num' => '0.00'])->height($n, 21);
        }
        if (array_sum($sums)) {
            $s->chart(['tur' => 'sutun', 'baslik' => 'Haftanın günlerine göre ortalama tıklama', 'bicim' => '0.0', 'adlar' => [$s->ref(15, 1, 21), ClickReport::DAYS], 'seriler' => [['ad' => 'Günlük ortalama', 'yer' => $s->ref(15, 11, 21), 'sayilar' => $week->pluck('ortalama')->all(), 'renk' => self::TEAL]]], [14, 16, 26, 27]);
            $s->chart(['tur' => 'sutun', 'baslik' => 'Saatlere göre tıklama', 'bicim' => '#,##0;;', 'adlar' => [$s->ref(4, 2, 4, 25), array_map(fn ($h) => sprintf('%02d', $h), range(0, 23))], 'seriler' => [['ad' => 'Tıklama', 'yer' => $s->ref(12, 2, 12, 25), 'sayilar' => $sums, 'renk' => self::TEAL]]], [27, 1, 42, 27]);
        }
    }

    private function untouched(): void
    {
        $rows = $this->report->untouched();
        if ($rows->isEmpty()) {
            return;
        }
        $s = $this->book->sheet('Tıklanmayanlar', [52, 18, 22, 24], 'F2A600', false);
        $this->title($s, 4, 'Bakılıyor ama tıklanmıyor');
        $s->row(4, 1, ['Ürün', 'Sayfasına bakan', 'Durum', 'Satın Al düğmesi'], [self::HEAD, self::FILTERED, self::HEAD, self::HEAD], 28);
        foreach ($rows as $i => $r) {
            $c = $this->cell($i);
            $s->row(5 + $i, 1, [$r['ad'], $r['bakan'], $r['durum'], $r['satilir'] ? 'Çalışıyor' : 'Yok'], [$c + ['b' => true, 'wrap' => true], $c + ['num' => '#,##0'], $c, $c + ($r['satilir'] ? [] : ['b' => true, 'color' => 'A8231A'])], mb_strlen($r['ad']) > 50 ? 32 : 21);
        }
        $s->head(4, 1, 4, $last = 4 + $rows->count())->bars("B5:B{$last}", 'F6C45A');
    }

    private function clicks(): void
    {
        $rows = $this->report->clicks(self::CLICKS);
        $all = $this->report->totals()['toplam'];
        $s = $this->book->sheet('Tıklama listesi', [13, 9, 58, 15, 14, 14, 14, 21, 48, 25, 16], '8F9BAA');
        $this->title($s, 11, 'Tek tek tıklamalar', $all > self::CLICKS ? 'Yalnız son '.number_format(self::CLICKS, 0, ',', '.').' tıklama; toplam '.number_format($all, 0, ',', '.') : null);
        $s->row(4, 1, ['Tarih', 'Saat', 'Ürün', 'Durum', 'Fiyat', 'Eski fiyat', 'Cihaz', 'Siteye geldiği yer', 'Önceki sayfa', 'Düğme', 'Dil'], [self::HEAD, self::HEAD, self::HEAD, self::HEAD, self::FILTERED, self::FILTERED, self::HEAD + ['indent' => 1], ...array_fill(0, 4, self::HEAD)], 28);
        $pages = $this->report->pageNames($rows->pluck('came_from')->filter()->unique());
        foreach ($rows as $i => $r) {
            $c = $this->cell($i);
            $money = $c + ['num' => '#,##0.00" TL"'];
            $s->row(5 + $i, 1, [$r->created_at, $r->created_at, $r->title, ClickReport::label('durum', $r->stock?->value), $r->price === null ? null : (float) $r->price, $r->list_price === null ? null : (float) $r->list_price, $r->device, $r->source, $pages[$r->came_from ?? ''] ?? null, ClickReport::label('dugme', $r->place), ClickReport::label('dil', $r->locale)],
                [$c + ['al' => 'left', 'num' => 'dd.mm.yyyy'], $c + ['num' => 'hh:mm', 'al' => 'center'], $c + ['b' => true], $c, $money, $money, $c + ['indent' => 1], $c, $c, $c, $c]);
        }
        $s->head(4, 1, 11, 4 + $rows->count());
    }

    private function notes(): void
    {
        $s = $this->book->sheet('Açıklamalar', [34, 92], '8F9BAA');
        $this->title($s, 2, 'Rakamlar ne demek?');
        $lines = [
            'Satın Al tıklaması' => 'Bir ziyaretçinin Satın Al (ya da ön sipariş) düğmesine basıp Destek Dükkan’a gitmesi. Satış sayısı değildir; satışı Dükkan’ın kendi raporunda görürsünüz.',
            'Neler sayılmaz?' => 'Aynı kişinin aynı ürüne yarım dakika içinde yeniden basması, panele giriş yapmış yöneticiler ve arama motoru programları.',
            'Kişi ve ziyaretçi' => 'Gün içinde bir kez sayılır. Aynı kişi ertesi gün gelirse yeniden sayılır. Kimin geldiği ya da bastığı hiçbir yerde tutulmaz.',
            'Önceki dönem' => 'Seçilen tarihlerin hemen öncesindeki, aynı uzunluktaki günler.',
            'Fiyat toplamı' => 'Tıklandıkları andaki etiket fiyatlarının toplamı. İlginin para karşılığını gösterir, kazanılan para değildir.',
            'Sayfasına bakan' => 'O tarihlerde ürünün sayfasını açan ziyaretçi. Birden çok dilde baskısı olan kitapta bütün baskılar için aynı sayıdır.',
            '100 bakışta tıklama' => 'Ürünün sayfasına bakan her 100 kişiye düşen tıklama. Bakan sayısı tıklamadan azsa hesaplanmaz.',
            'Siteye geldiği yer' => 'O gün siteye ilk girişte gelinen yer. “Doğrudan”: adresi yazan, sık kullanılanlardan açan ya da kaynağını söylemeyen uygulamalardan gelenler.',
            'Önceki sayfa' => 'Ürün sayfasına sitenin hangi sayfasından geçildiği.',
            'Boş kalan hücreler' => 'Bilgi o gün henüz toplanmıyordu ya da ziyaretçinin tarayıcısı söylemedi.',
        ];
        $row = 4;
        foreach ($lines as $name => $text) {
            $s->row($row, 1, [$name, $text], [['b' => true, 'line' => self::LINE, 'val' => 'top'], ['wrap' => true, 'line' => self::LINE, 'val' => 'top']], mb_strlen($text) > 95 ? 36 : 22);
            $row++;
        }
    }

    /** @param array{0: int, 1: int, 2: int, 3: int} $place */
    private function bar(Sheet $s, string $key, string $title, array $place): void
    {
        if ([$names, $labels, $where, $values] = $this->ranges[$key] ?? null) {
            $s->chart(['tur' => 'cubuk', 'baslik' => $title, 'adlar' => [$names, $labels], 'seriler' => [['ad' => 'Tıklama', 'yer' => $where, 'sayilar' => $values, 'renk' => self::TEAL]]], $place);
        }
    }

    private function title(Sheet $s, int $columns, string $title, ?string $note = null): void
    {
        $s->area(1, 1, 1, $columns, $title, ['b' => true, 'size' => 18, 'color' => self::DEEP])->height(1, 32);
        $s->area(2, 1, 1, $columns, $note ?? $this->day($this->report->from).' – '.$this->day($this->report->to), ['color' => self::SOFT])->height(2, 20)->height(3, 8);
    }

    private function heading(Sheet $s, int $row, int $column, int $columns, string $text): void
    {
        $s->area($row, $column, 1, $columns, $text, ['b' => true, 'size' => 14, 'color' => self::DEEP, 'line' => self::TEAL])->height($row, 28);
    }

    /** @return array<string, string> okunsun diye satırlar bir açık bir koyu */
    private function cell(int $i): array
    {
        return ['line' => 'E6EBEF'] + ($i % 2 ? ['bg' => 'F8FAFB'] : []);
    }

    private function day(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->locale('tr')->isoFormat('D MMMM YYYY');
    }
}

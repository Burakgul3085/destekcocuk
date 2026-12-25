<?php

namespace App\Support;

use App\Support\Excel\Sheet;

/** Satın Al raporunun Excel dosyası: özet ve grafikler başta, ayrıntılar ayrı sayfalarda */
class ClickWorkbook extends ReportWorkbook
{
    /** Tek tek tıklama listesinin sınırı; aşılırsa sayfada yazar */
    public const CLICKS = 20000;

    protected const UNIT = 'Tıklama';

    public function __construct(private readonly ClickReport $report)
    {
        parent::__construct($report);
    }

    public function save(string $path): void
    {
        $summary = $this->open('Satın Al raporu');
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
        $diff = $t['toplam'] - $t['onceki'];
        $cards = [
            ['Satın Al tıklaması', $t['toplam'], '#,##0', $diff ? abs($diff).($diff > 0 ? ' fazla' : ' az').', önceki döneme göre' : 'Önceki dönemle aynı'],
            ['Dükkân’a giden kişi', $funnel['basan'] ?? '–', '#,##0', $funnel ? 'Günde bir kez sayılır' : 'Yeni ölçülüyor'],
            ['Ziyaretten tıklamaya', $funnel && $funnel['gelen'] ? $funnel['basan'] / $funnel['gelen'] : '–', '0.0%', $funnel ? 'Gelen kişiden basana' : 'Yeni ölçülüyor'],
            ['Günlük ortalama', $t['toplam'] / $this->report->days(), '0.0', 'Günde tıklama'],
            ['Fiyat toplamı', $t['toplam'] > $t['fiyatsiz'] ? $t['tutar'] : '–', '#,##0" TL"', $t['fiyatsiz'] ? $t['fiyatsiz'].' tıklamanın fiyatı yok' : 'Satış geliri değildir'],
            ['Ön siparişten', $t['onsiparis'], '#,##0', $t['toplam'] ? '%'.round($t['onsiparis'] / $t['toplam'] * 100).' pay' : 'Tıklama yok'],
        ];
        $this->cover($s, 'Satın Al raporu');
        $this->cards($s, $cards);
        $row = $this->findings($s, 10);
        if (! $t['toplam']) {
            $s->area($row, 2, 2, 12, 'Bu tarihlerde Satın Al’a basılmamış.', ['al' => 'center', 'size' => 13, 'color' => self::SOFT]);

            return;
        }

        $this->line($s, $this->report->daily() ? 'Günlere göre tıklama' : 'Aylara göre tıklama', $row);
        $row += 16;
        $this->bar($s, 'urun', 'En çok tıklanan ürünler', [$row, 2, $row + 18, 8]);
        $this->bar($s, 'yazar', 'En çok ilgi gören yazarlar', [$row, 8, $row + 18, 14]);
        $row += 19;
        // Bilgisi olan ilk üç dağılım; yeni toplanan bilgi henüz yoksa boş grafik konmaz
        $rings = collect(['cihaz' => 'Hangi cihazla?', 'kaynak' => 'Siteye nereden gelmişler?', 'durum' => 'Satışta mı, ön siparişte mi?', 'dil' => 'Hangi dilde?'])->filter(fn ($_, $k) => isset($this->ranges[$k]))->take(3);
        $this->rings($s, $rings->all(), $row);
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
        $row = $this->blocks($s, $blocks);
        $s->area($row, 1, 1, 7, 'Yazar, yaş, tür ve seride bir kitap birden çok satıra yazılabilir; payların toplamı 100’ü geçebilir. Silinen kitaplar ve setler bu dört tabloda yoktur.', ['color' => self::SOFT, 'i' => true, 'wrap' => true, 'size' => 10])->height($row, 32);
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
        $pages = VisitReport::names($rows->pluck('came_from')->filter()->unique());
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
        $this->explain($s, $lines);
    }
}

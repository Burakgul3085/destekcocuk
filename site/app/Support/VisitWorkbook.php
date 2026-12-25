<?php

namespace App\Support;

use App\Support\Excel\Sheet;

/** Ziyaret raporunun Excel dosyası: özet ve grafikler başta, ayrıntılar ayrı sayfalarda */
class VisitWorkbook extends ReportWorkbook
{
    protected const UNIT = 'Ziyaretçi';

    public function __construct(private readonly VisitReport $report)
    {
        parent::__construct($report);
    }

    public function save(string $path): void
    {
        $summary = $this->open('Ziyaret raporu');
        $this->days();
        $this->pages();
        $this->splits();
        $this->hours();
        $this->paths();
        $this->lists();
        $this->notes();
        $this->summary($summary);
        $this->book->save($path);
    }

    private function summary(Sheet $s): void
    {
        $t = $this->report->totals();
        $diff = $t['ziyaretci'] - $t['onceki'];
        $this->cover($s, 'Ziyaret raporu');
        $this->cards($s, [
            ['Ziyaretçi', $t['ziyaretci'], '#,##0', $diff ? number_format(abs($diff), 0, ',', '.').($diff > 0 ? ' fazla' : ' az').', önceki döneme göre' : 'Önceki dönemle aynı'],
            ['Sayfa görüntüleme', $t['goruntuleme'], '#,##0', 'Önceki dönemde '.number_format($t['onceki_goruntuleme'], 0, ',', '.')],
            ['Günlük ortalama', $t['ziyaretci'] / $this->report->days(), '#,##0.0', 'Günde ziyaretçi'],
            ['Kişi başına', $t['ziyaretci'] ? $t['goruntuleme'] / $t['ziyaretci'] : '–', '0.0', 'Sayfa görüntüleme'],
            ['Bir sayfada kalma', VisitReport::time($t['sure']), '@', $t['sure'] === null ? 'Yeni ölçülüyor' : 'Ortalama'],
            ['Tek sayfa bakıp çıkan', $t['tek'] === null ? '–' : $t['tek'] / 100, '0%', $t['tek'] === null ? 'Yeni ölçülüyor' : 'Başka sayfa açmayan'],
        ]);
        $row = $this->findings($s, 10);
        if (! $t['goruntuleme']) {
            $s->area($row, 2, 2, 12, 'Bu tarihlerde ziyaret yok.', ['al' => 'center', 'size' => 13, 'color' => self::SOFT]);

            return;
        }
        $this->line($s, $this->report->daily() ? 'Günlere göre ziyaretçi' : 'Aylara göre ziyaretçi', $row);
        $row += 16;
        $this->bar($s, 'sayfa', 'En çok ziyaret edilen sayfalar', [$row, 2, $row + 18, 8]);
        $this->bar($s, 'kitap', 'En çok bakılan kitaplar', [$row, 8, $row + 18, 14]);
        $row += 19;
        $this->rings($s, array_slice(array_intersect_key(['yol' => 'Hangi yoldan geldiler?', 'cihaz' => 'Hangi cihazla?', 'derinlik' => 'Kaç sayfa gezdiler?', 'dil' => 'Hangi dilde?'], $this->ranges), 0, 3), $row);
        $row += 16;
        $this->heading($s, $row++, 2, 12, 'Ziyaretler neye dönüştü?');
        foreach ($this->report->results() as $i => $r) {
            $card = ['bg' => self::PALE, 'al' => 'center', 'gap' => 'FFFFFF'];
            $s->area($row + 1, 2 + $i * 3, 1, 3, $r['ad'], $card + ['color' => self::SOFT, 'size' => 10])->area($row + 2, 2 + $i * 3, 1, 3, $r['sayi'], $card + ['b' => true, 'size' => 20, 'color' => self::DEEP, 'num' => '#,##0'])
                ->area($row + 3, 2 + $i * 3, 1, 3, 'Önceki dönemde '.number_format($r['onceki'], 0, ',', '.'), $card + ['color' => self::SOFT, 'size' => 9]);
        }
        $s->height($row, 8)->height($row + 1, 22)->height($row + 2, 32)->height($row + 3, 22);
    }

    private function days(): void
    {
        $daily = $this->report->daily();
        $rows = $this->report->series();
        $views = $this->report->series('views');
        $clicks = (new ClickReport($this->report->from, $this->report->to))->series();
        $before = $daily ? $this->report->previous()->series() : null;
        $s = $this->book->sheet($daily ? 'Günlere göre' : 'Aylara göre', $daily ? [15, 16, 15, 17, 13, 19, 18] : [22, 16, 20, 20], self::TEAL, false);
        $columns = $daily ? 7 : 4;
        $this->title($s, $columns, $daily ? 'Günlere göre ziyaret' : 'Aylara göre ziyaret');
        $s->row(4, 1, $daily ? ['Tarih', 'Gün', 'Ziyaretçi', 'Önceki dönem', 'Fark', 'Sayfa görüntüleme', 'Satın Al tıklaması'] : ['Ay', 'Ziyaretçi', 'Sayfa görüntüleme', 'Satın Al tıklaması'], $daily ? [self::HEAD, self::HEAD, ...array_fill(0, 5, self::FILTERED)] : [self::HEAD, ...array_fill(0, 3, self::FILTERED)], 34);
        $last = 4 + $rows->count();
        foreach ($rows as $i => $r) {
            $n = 5 + $i;
            $cell = $this->cell($i);
            $count = $cell + ['num' => '#,##0'];
            $daily
                ? $s->row($n, 1, [$r['tarih'], $r['tarih']->locale('tr')->isoFormat('dddd'), $r['sayi'], $before[$i]['sayi'], ['f' => "C{$n}-D{$n}", 'v' => $r['sayi'] - $before[$i]['sayi']], $views[$i]['sayi'], $clicks[$i]['sayi']], [$cell + ['al' => 'left'], $cell, $count, $count, $cell + ['num' => '+#,##0;-#,##0;0'], $count, $count])
                : $s->row($n, 1, [$r['ad'], $r['sayi'], $views[$i]['sayi'], $clicks[$i]['sayi']], [$cell, $count, $count, $count]);
        }
        $total = fn (int $c, int $sum) => ['f' => 'SUM('.Sheet::range(5, $c, $last, $c).')', 'v' => $sum];
        [$now, $old] = [$rows->sum('sayi'), $before?->sum('sayi')];
        $s->row($last + 1, 1, $daily ? ['Toplam', null, $total(3, $now), $total(4, $old), $total(5, $now - $old), $total(6, $views->sum('sayi')), $total(7, $clicks->sum('sayi'))] : ['Toplam', $total(2, $now), $total(3, $views->sum('sayi')), $total(4, $clicks->sum('sayi'))], ['b' => true, 'bg' => self::PALE, 'num' => '#,##0'], 24);
        $column = $daily ? 3 : 2;
        $s->head(4, 1, $columns, $last)->bars(Sheet::range(5, $column, $last, $column), '7DBBD0');

        $this->ranges['gun'] = [[$s->ref(5, 1, $last), $daily ? $rows->map(fn ($r) => (int) Sheet::serial($r['tarih']))->all() : $rows->pluck('ad')->all(), $daily ? 'd mmm' : null], null, $s->ref(5, $column, $last), $rows->pluck('sayi')->all()];
        if ($daily) {
            $this->ranges['once'] = [$s->ref(5, 1, $last), [], $s->ref(5, 4, $last), $before->pluck('sayi')->all()];
        }
    }

    private function pages(): void
    {
        $all = $this->report->pages();
        $rows = $all->where('silindi', false)->sortByDesc('ziyaretci')->values();
        $gone = $all->where('silindi', true);
        $s = $this->book->sheet('Sayfalar', [7, 52, 20, 14, 16, 12, 17, 19, 16], self::TEAL);
        $this->title($s, 9, 'Sayfalara göre');
        $s->row(4, 1, ['Sıra', 'Sayfa', 'Tür', 'Ziyaretçi', 'Önceki dönem', 'Fark', 'Görüntüleme', 'Kalma süresi (sn)', 'Satın Al'], [self::HEAD, self::HEAD, self::HEAD, ...array_fill(0, 6, self::FILTERED)], 34);
        if ($rows->isEmpty()) {
            $s->area(5, 1, 1, 9, 'Bu tarihlerde ziyaret yok.', ['color' => self::SOFT, 'al' => 'center']);

            return;
        }
        $last = 4 + $rows->count();
        foreach ($rows as $i => $p) {
            $n = 5 + $i;
            $c = $this->cell($i);
            $count = $c + ['num' => '#,##0'];
            $s->row($n, 1, [$i + 1, $p['ad'], VisitReport::TYPES[$p['tur']] ?? '', $p['ziyaretci'], $p['onceki'], ['f' => "D{$n}-E{$n}", 'v' => $p['ziyaretci'] - $p['onceki']], $p['goruntuleme'], $p['sure'] === null ? null : (int) round($p['sure']), $p['tiklama']],
                [$c + ['al' => 'center', 'color' => self::SOFT], $c + ['b' => true, 'wrap' => true], $c, $count, $count, $c + ['num' => '+#,##0;-#,##0;0'], $count, $count, $count], mb_strlen($p['ad']) > 48 ? 34 : 21);
        }
        // Süzgeçle bir tür seçilince toplam da ona göre değişir. Ziyaretçi toplanmaz: aynı kişi birçok sayfada sayılır
        $sum = fn (string $c, string $key) => ['f' => "SUBTOTAL(109,{$c}5:{$c}{$last})", 'v' => $rows->sum($key)];
        $s->row($last + 1, 1, [null, 'Toplam', null, null, null, null, $sum('G', 'goruntuleme'), null, $sum('I', 'tiklama')], ['b' => true, 'bg' => self::PALE, 'num' => '#,##0'], 24);
        if ($gone->isNotEmpty()) {
            $s->area($last + 2, 1, 1, 9, 'Sonradan silinen '.$gone->count().' içeriğe yapılan '.number_format($gone->sum('goruntuleme'), 0, ',', '.').' görüntüleme bu listede yok, genel toplamda var.', ['color' => self::SOFT, 'i' => true, 'size' => 10])->height($last + 2, 24);
        }
        $s->head(4, 1, 9, $last)->bars("D5:D{$last}", '7DBBD0');
        $end = min($last, 14);
        $this->ranges['sayfa'] = [$s->ref(5, 2, $end), $rows->take(10)->pluck('ad')->all(), $s->ref(5, 4, $end), $rows->take(10)->pluck('ziyaretci')->all()];
    }

    private function splits(): void
    {
        $r = $this->report;
        $all = max(1, $r->totals()['ziyaretci']);
        $top = fn (string $type) => $r->pages()->where('silindi', false)->where('tur', $type)->sortByDesc('ziyaretci')->take(15)->map(fn ($p) => ['ad' => $p['ad'], 'sayi' => $p['ziyaretci'], 'pay' => $p['ziyaretci'] / $all * 100])->values();
        $s = $this->book->sheet('Dağılımlar', [38, 12, 10, 4, 38, 12, 10], self::TEAL, false);
        $this->title($s, 7, 'Kim, nereden, neyle?');
        $row = $this->blocks($s, [
            [['yol', 'Geldiği yol', $r->channels()], ['kaynak', 'Geldiği site', $r->split('kaynak', 40)]],
            [['cihaz', 'Cihaz', $r->split('cihaz')], ['dil', 'Sitenin dili', $r->split('dil')]],
            [['derinlik', 'Bir günde baktığı sayfa', $r->depth()], ['giris', 'Siteye girdiği ilk sayfa', $r->landings(15)]],
            [['kitap', 'Kitaplar', $top('kitap')], ['yazi', 'Blog yazıları', $top('yazi')]],
            [['kisi', 'Yazar ve çizerler', $top('kisi')], ['seri', 'Seriler', $top('seri')]],
        ]);
        $s->area($row, 1, 1, 7, 'Kitap, yazı, kişi ve seri tablolarındaki pay, bütün ziyaretçilerin ne kadarının o sayfaya baktığıdır. Bir kişi birden çok sayfaya baktığı için toplamı 100’ü geçebilir.', ['color' => self::SOFT, 'i' => true, 'wrap' => true, 'size' => 10])->height($row, 32);
    }

    private function paths(): void
    {
        if (($rows = $this->report->paths(100))->isEmpty()) {
            return;
        }
        $s = $this->book->sheet('Site içi yollar', [100, 14, 12], self::TEAL);
        $this->title($s, 3, 'Site içinde nereden nereye geçtiler?');
        $s->row(4, 1, ['Geçiş', 'Kaç kez', 'Payı'], [self::HEAD, self::FILTERED, self::FILTERED], 28);
        foreach ($rows as $i => $r) {
            $c = $this->cell($i);
            $s->row(5 + $i, 1, [$r['ad'], $r['sayi'], $r['pay'] / 100], [$c + ['wrap' => true], $c + ['num' => '#,##0'], $c + ['num' => '0.0%']], mb_strlen($r['ad']) > 95 ? 34 : 21);
        }
        $last = 4 + $rows->count();
        $s->head(4, 1, 3, $last)->bars("B5:B{$last}", '7DBBD0');
    }

    /** Aranan sözler ve bulunamayan adresler */
    private function lists(): void
    {
        $lists = [
            ['Aramalar', 'Sitede ne aradılar?', 'Aranan söz', $this->report->searches(500), 'bulundu', ['Bulundu', 'Sonuç yok']],
            ['Bulunamayanlar', 'Açılmak istenen ama sitede olmayan adresler', 'Adres', $this->report->missing(500), 'duzeldi', ['Düzeltildi', 'Açılmıyor']],
        ];
        foreach ($lists as [$name, $title, $head, $rows, $key, [$good, $bad]]) {
            if ($rows->isEmpty()) {
                continue;
            }
            $s = $this->book->sheet($name, [70, 14, 18], 'F2A600', false);
            $this->title($s, 3, $title);
            $s->row(4, 1, [$head, 'Kaç kez', 'Durum'], [self::HEAD, self::FILTERED, self::HEAD + ['indent' => 1]], 28);
            foreach ($rows as $i => $r) {
                $c = $this->cell($i);
                $s->row(5 + $i, 1, [$r['ad'], $r['sayi'], $r[$key] ? $good : $bad], [$c + ['b' => true, 'wrap' => true], $c + ['num' => '#,##0'], $c + ['indent' => 1] + ($r[$key] ? [] : ['b' => true, 'color' => 'A8231A'])], mb_strlen($r['ad']) > 66 ? 34 : 21);
            }
            $last = 4 + $rows->count();
            $s->head(4, 1, 3, $last)->bars("B5:B{$last}", 'F6C45A');
        }
    }

    private function notes(): void
    {
        $s = $this->book->sheet('Açıklamalar', [34, 92], '8F9BAA');
        $this->title($s, 2, 'Rakamlar ne demek?');
        $start = $this->report->started();
        $this->explain($s, array_filter([
            'Ziyaretçi' => 'Siteyi o gün açan kişi. Gün içinde bir kez sayılır, ertesi gün gelirse yeniden sayılır. Kimin geldiği hiçbir yerde tutulmaz.',
            'Sayfa görüntüleme' => 'Açılan bütün sayfalar. Aynı kişinin aynı sayfayı yeniden açması da sayılır.',
            'Neler sayılmaz?' => 'Panele giriş yapmış yöneticilerin gezintisi ve arama motoru programları.',
            'Önceki dönem' => 'Seçilen tarihlerin hemen öncesindeki, aynı uzunluktaki günler.',
            'Kalma süresi' => 'Sayfanın ekranda açık kaldığı ortalama süre. Bir dakika boyunca hiçbir şey yapılmazsa süre durur.',
            'Tek sayfa bakıp çıkan' => 'O gün yalnız bir sayfaya bakan ziyaretçilerin payı.',
            'Geldiği yol ve site' => 'O gün siteye ilk girişte gelinen yer. “Doğrudan”: adresi yazan, sık kullanılanlardan açan ya da kaynağını söylemeyen uygulamalardan gelenler.',
            'Gün ve saat' => 'Kutudaki sayı, o saatte sitede olan kişidir. Birkaç saat gezen biri her saatte sayılır; bu yüzden saatlerin toplamı günün ziyaretçisinden büyük olabilir.',
            'Aramalar' => 'Arama kutusunda Enter’a basılan sözler. E-posta ve telefon gibi kişisel olabilecek yazılar kaydedilmez.',
            'Bulunamayan adresler' => 'Eski ya da yanlış bağlantılar. Panelde Taşınan adresler bölümünden doğru sayfaya gönderilebilir.',
            'Ölçüm başlangıcı' => $start ? 'Kalma süresi, gezilen sayfa sayısı, saatler, giriş sayfaları, yollar ve aramalar '.$this->day($start).' gününden beri toplanıyor. Daha önceki günlerde bu bilgiler yok.' : null,
        ]));
    }
}

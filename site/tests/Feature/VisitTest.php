<?php

namespace Tests\Feature;

use App\Filament\Pages\VisitReportPage;
use App\Models\Redirect;
use App\Support\VisitReport;
use App\Support\Visits;
use App\Support\VisitWorkbook;
use DOMDocument;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;
use ZipArchive;

class VisitTest extends TestCase
{
    use MakesContent;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148 Safari/604.1';

    private function visit(string $path, array $extra = [], string $agent = self::PHONE, string $ip = '10.0.0.1'): void
    {
        $this->withHeaders(['User-Agent' => $agent])->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/sayac', ['yol' => $path] + $extra)->assertNoContent();
    }

    private function tally(string $kind, string $name): array
    {
        $row = DB::table('visit_counts')->where('kind', $kind)->where('name', $name)->first();

        return $row ? [(int) $row->views, (int) $row->visitors] : [0, 0];
    }

    public function test_a_visit_is_counted_once_per_visitor_without_cookies(): void
    {
        $book = $this->book();
        $this->visit('/kitaplar', ['kaynak' => 'www.google.com.tr']);
        $this->visit('/kitaplar/'.$book->slug);
        $this->visit('/kitaplar/'.$book->slug);
        $this->visit('/en/books', ['utm' => 'instagram'], 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130', '10.0.0.2');

        $this->assertSame([4, 2], $this->tally('toplam', 'site'));
        $this->assertSame([2, 1], $this->tally('sayfa', "kitap:{$book->id}"));
        $this->assertSame([2, 2], $this->tally('sayfa', 'sayfa:books.index'));
        $this->assertSame([1, 1], $this->tally('kaynak', 'Google'));
        $this->assertSame([1, 1], $this->tally('kaynak', 'Instagram'));
        $this->assertSame([1, 1], $this->tally('cihaz', 'Telefon'));
        $this->assertSame([1, 1], $this->tally('cihaz', 'Bilgisayar'));
        $this->assertSame([1, 1], $this->tally('dil', 'en'));
        // Ziyaretçinin adresi ya da tarayıcısı saklanmaz
        $this->assertSame(0, DB::table('visit_marks')->where('mark', 'like', '%10.0.0%')->count());
    }

    public function test_robots_admins_and_unknown_pages_are_not_counted(): void
    {
        $this->visit('/', [], 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
        $this->visit('/kitaplar/boyle-bir-kitap-yok');
        $this->visit('https://baska-site.com/');
        $this->visit('/yonetim');
        $this->asAdmin();
        $this->visit('/');

        $this->assertSame(0, DB::table('visit_counts')->count());
    }

    public function test_draft_pages_are_not_counted(): void
    {
        $book = $this->book(['is_published' => false]);
        $this->visit('/kitaplar/'.$book->slug);

        $this->assertSame([0, 0], $this->tally('sayfa', "kitap:{$book->id}"));
    }

    public function test_visitors_get_no_cookie_but_forms_still_work(): void
    {
        $response = $this->get('/kitaplar')->assertOk();
        $this->assertSame([], $response->headers->getCookies());
        $this->visit('/');
        $this->assertSame([1, 1], $this->tally('toplam', 'site'));
    }

    public function test_marks_are_removed_the_next_day(): void
    {
        $this->visit('/');
        $this->travel(1)->days();
        Visits::prune();
        $this->assertSame(0, DB::table('visit_marks')->count());
        $this->assertSame(1, DB::table('visit_counts')->where('kind', 'toplam')->value('visitors'));
    }

    public function test_report_shows_totals_top_pages_and_downloads(): void
    {
        $book = $this->book(['title' => 'Göl Kıyısında']);
        $this->visit('/kitaplar/'.$book->slug);
        $this->visit('/', [], self::PHONE, '10.0.0.9');

        $report = VisitReport::between(today()->subDays(6)->toDateString(), today()->toDateString());
        $this->assertSame(['ziyaretci' => 2, 'goruntuleme' => 2], array_intersect_key($report->totals(), ['ziyaretci' => 0, 'goruntuleme' => 0]));
        $this->assertSame('Göl Kıyısında', $report->pages('kitap')->first()['ad']);

        $this->asAdmin();
        $this->get('/yonetim/ziyaret-raporu')->assertOk()->assertSee('Göl Kıyısında')->assertSee('Telefon');
        Livewire::test(VisitReportPage::class)->callAction('excel')->assertFileDownloaded('ziyaret-raporu-'.today()->subDays(29)->toDateString().'-'.today()->toDateString().'.xlsx');
        // Boş dönem bozulmaz
        $this->get('/yonetim/ziyaret-raporu?bas=2020-01-01&son=2020-01-07')->assertOk()->assertSee('Ziyaret raporu');
        $this->get('/yonetim/ziyaret-raporu?bas=yanlis&son=2099-99-99')->assertOk();
    }

    public function test_details_are_kept_only_as_daily_totals(): void
    {
        $this->travelTo('2026-12-20 20:15');
        $book = $this->book();
        $this->visit('/', ['kaynak' => 'google.com']);
        $this->visit('/kitaplar', ['once' => '/']);
        $this->visit('/kitaplar/'.$book->slug, ['once' => '/kitaplar']);
        $this->visit('/kitaplar/'.$book->slug, ['once' => '/kitaplar/'.$book->slug]); // yenileme geçiş değildir
        $this->visit('/iletisim', ['once' => 'https://kotu.example/<script>']);
        $this->visit('/', [], self::PHONE, '10.0.0.2');

        $this->assertSame([6, 2], $this->tally('saat', '20'));
        $this->assertSame(2, $this->tally('giris', 'sayfa:home')[1]);
        $this->assertSame(1, DB::table('visit_counts')->where('kind', 'giris')->count(), 'yalnız günün ilk sayfası giriştir');
        $this->assertSame(1, $this->tally('gecis', 'sayfa:home>sayfa:books.index')[0]);
        $this->assertSame(1, $this->tally('gecis', "sayfa:books.index>kitap:{$book->id}")[0]);
        $this->assertSame(2, DB::table('visit_counts')->where('kind', 'gecis')->count());
        // Dört ayrı sayfaya bakan ile tek sayfaya bakan
        $this->assertSame([1, 0, 1], array_map(fn ($n) => $this->tally('derinlik', $n)[1], ['1', '2-3', '4-7']));

        $this->assertSame(['day', 'kind', 'name', 'views', 'visitors', 'seconds'], DB::getSchemaBuilder()->getColumnListing('visit_counts'));
        $this->assertEqualsCanonicalizing(['day', 'mark', 'source', 'pages'], DB::getSchemaBuilder()->getColumnListing('visit_marks'), 'ziyaretçi bilgisi tutulmaz');
    }

    public function test_time_on_page_cannot_be_made_up(): void
    {
        $time = fn () => (array) DB::table('visit_counts')->where('kind', 'sure')->first(['name', 'views', 'seconds']);
        $this->visit('/kitaplar', ['sure' => 40, 'ilk' => 1]);
        $this->assertSame([], $time(), 'açılmamış sayfanın süresi olmaz');

        $this->visit('/kitaplar');
        foreach (['-5', '0', 'abc', ''] as $wrong) {
            $this->visit('/kitaplar', ['sure' => $wrong, 'ilk' => 1]);
        }
        $this->assertSame([], $time());
        $this->visit('/kitaplar', ['sure' => 40, 'ilk' => 1]);
        $this->visit('/kitaplar', ['sure' => 20, 'ilk' => 0]); // aynı açılışın devamı
        $this->assertSame(['name' => 'sayfa:books.index', 'views' => 1, 'seconds' => 60], $time());
        $this->visit('/kitaplar', ['sure' => 999999, 'ilk' => 1]);
        $this->assertSame(1860, $time()['seconds']);
        $this->assertSame([1, 1], $this->tally('sayfa', 'sayfa:books.index'), 'süre bildirimi ziyaret sayılmaz');

        $report = VisitReport::between(null, null);
        $this->assertSame(930.0, $report->totals()['sure']);
        $this->assertSame(['–', '45 sn', '1 dk', '15 dk 30 sn'], array_map(VisitReport::time(...), [null, 45.2, 60.0, 930.0]));
    }

    public function test_searches_and_missing_addresses_are_cleaned(): void
    {
        foreach (['  PİKO  ', 'piko', 'Işık', '9786051234567', "o'nun kitabı"] as $text) {
            $this->visit('/ara', ['ara' => $text, 'bulunan' => 2]);
        }
        foreach (['ali@ornek.com', '0532 111 22 33', 'a', '<b>x</b>', str_repeat('uzun ', 20), '', '=cmd'] as $text) {
            $this->visit('/ara', ['ara' => $text, 'bulunan' => 0]);
        }
        $this->assertSame([2, 1], $this->tally('arama', 'piko'));
        $this->assertEqualsCanonicalizing(['piko', 'ışık', '9786051234567', "o'nun kitabı"], DB::table('visit_counts')->pluck('name')->all());

        DB::table('visit_counts')->delete();
        foreach (['/eski-kitap', '/kitaplar', '/wp-login.php', '/.env', '//kotu.example', '/a?b=c', '/ali@ornek.com', '/uye/05321112233', 'javascript:1', '/'.str_repeat('a', 200)] as $path) {
            $this->visit($path, ['kayip' => 1]);
        }
        $this->assertSame(['/eski-kitap'], DB::table('visit_counts')->where('kind', 'kayip')->pluck('name')->all());
        $this->assertFalse(VisitReport::between(null, null)->missing()->first()['duzeldi']);
        Redirect::create(['path' => '/eski-kitap', 'target' => '/kitaplar']);
        $this->assertTrue(VisitReport::between(null, null)->missing()->first()['duzeldi']);

        // Kötü niyetli biri listeyi sınırsız büyütemez
        DB::table('visit_counts')->insert(array_map(fn ($i) => ['day' => today()->toDateString(), 'kind' => 'arama', 'name' => "söz {$i}", 'views' => 1, 'visitors' => 1], range(1, 300)));
        $this->visit('/ara', ['ara' => 'yeni söz', 'bulunan' => 1]);
        $this->visit('/ara', ['ara' => 'söz 7', 'bulunan' => 1]);
        $this->assertSame([0, 0], $this->tally('arama', 'yeni söz'));
        $this->assertSame(2, $this->tally('arama', 'söz 7')[0]);
    }

    public function test_pages_tell_the_counter_what_they_are(): void
    {
        $this->get('/olmayan-sayfa')->assertNotFound()->assertSee('data-kayip', false);
        $this->get('/ara?q=yokboyle')->assertOk()->assertSee('data-arama="0"', false);
        $this->get('/kitaplar')->assertOk()->assertDontSee('data-kayip', false);
    }

    /** Raporun hesaplarını sınamak için bilinen sayılar */
    private function fill(int $live, int $gone): void
    {
        $rows = [];
        $add = function (string $day, string $kind, string $name, int $visitors, int $views, int $seconds = 0) use (&$rows) {
            $rows[] = compact('day', 'kind', 'name', 'views', 'visitors', 'seconds');
        };
        $add('2026-12-10', 'toplam', 'site', 20, 50);
        $add('2026-12-10', 'sayfa', "kitap:{$live}", 4, 6);
        foreach ([['2026-12-18', 30], ['2026-12-19', 10]] as [$day, $n]) {
            $add($day, 'toplam', 'site', $n, $n * 3);
            $add($day, 'sayfa', "kitap:{$live}", $n / 2, $n);
            $add($day, 'sayfa', "kitap:{$gone}", $n, $n);
        }
        foreach (['Google' => 18, 'Bing' => 2, 'Instagram' => 10, 'Doğrudan' => 6, 'okul.example' => 4] as $name => $n) {
            $add('2026-12-18', 'kaynak', $name, $n, $n);
        }
        $add('2026-12-18', 'saat', '20', 25, 60);
        $add('2026-12-19', 'saat', '21', 9, 20);
        $add('2026-12-18', 'derinlik', '1', 30, 30);
        $add('2026-12-18', 'derinlik', '2-3', 10, 10);
        $add('2026-12-18', 'giris', 'sayfa:home', 30, 30);
        $add('2026-12-18', 'giris', "kitap:{$live}", 10, 10);
        $add('2026-12-18', 'gecis', "sayfa:home>kitap:{$live}", 0, 7);
        $add('2026-12-18', 'gecis', "kitap:{$live}>sayfa:contact", 0, 3);
        $add('2026-12-18', 'sure', "kitap:{$live}", 0, 4, 200);
        $add('2026-12-18', 'aramayok', 'dinozor', 2, 9);
        $add('2026-12-18', 'arama', 'piko', 2, 3);
        $add('2026-12-18', 'kayip', '/katalog.pdf', 2, 5);
        DB::table('visit_counts')->insert($rows);
    }

    public function test_report_answers_where_when_and_what(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $live = $this->book(['title' => 'Göl Kıyısında', 'slug' => 'gol']);
        $gone = $this->book(['title' => 'Eski Kitap', 'slug' => 'eski']);
        $this->fill($live->id, $gone->id);
        $gone->delete();
        $report = VisitReport::between('2026-12-14', '2026-12-20');

        $this->assertSame(['ziyaretci' => 40, 'goruntuleme' => 120, 'onceki' => 20, 'onceki_goruntuleme' => 50, 'sure' => 50.0, 'olcum' => 4, 'tek' => 75.0],
            array_map(fn ($v) => is_int($v) ? $v : (float) $v, $report->totals()));
        $this->assertSame([['Arama motoru', 20], ['Sosyal medya', 10], ['Doğrudan', 6], ['Başka siteler', 4]], $report->channels()->map(fn ($r) => [$r['ad'], $r['sayi']])->all());
        $this->assertSame([25, 9], [$report->hours()[4][20], $report->hours()[5][21]]); // cuma ve cumartesi
        $this->assertSame(30.0, $report->weekdays()[4]['ortalama']);
        $this->assertSame(['Ana sayfa' => 30, 'Kitap: Göl Kıyısında' => 10], $report->landings()->pluck('sayi', 'ad')->all());
        $this->assertSame(['Ana sayfa' => 7], $report->moves("kitap:{$live->id}", true)->pluck('sayi', 'ad')->all());
        $this->assertSame(['İletişim' => 3], $report->moves("kitap:{$live->id}", false)->pluck('sayi', 'ad')->all());
        $this->assertSame([['dinozor', 9, false], ['piko', 3, true]], $report->searches()->map(fn ($r) => array_values($r))->all());
        $page = $report->pages()["kitap:{$live->id}"];
        $this->assertSame([20, 40, 4, 50.0, 0], [$page['ziyaretci'], $page['goruntuleme'], $page['onceki'], $page['sure'], $page['tiklama']]);
        $this->assertTrue($report->pages()["kitap:{$gone->id}"]['silindi']);
        $this->assertSame('2026-12-18', $report->started()->toDateString());
        $this->assertNull(VisitReport::between('2026-12-19', '2026-12-20')->started());

        $titles = implode(' | ', array_column($report->findings(), 'baslik'));
        foreach (['Ziyaretçi 20 arttı', 'En çok ilgi gören: Göl Kıyısında', 'En çok gelinen yol: Arama motoru', 'En hareketli gün: Cuma', 'Aranıyor ama bulunamıyor: “dinozor”', 'Bulunamayan adres: /katalog.pdf', 'Her 100 kişiden 75'] as $part) {
            $this->assertStringContainsString($part, $titles);
        }
        $this->assertStringNotContainsString('Sayılar henüz az', $titles);

        $this->asAdmin();
        $this->get('/yonetim/ziyaret-raporu?bas=2026-12-14&son=2026-12-20')->assertOk()->assertSee('dinozor')->assertSee('/katalog.pdf')->assertSee('18 Aralık 2026 gününden beri');
        // Silinen içerik, istenmedikçe listede yer almaz; satırın kendi raporu açılır
        $table = Livewire::withQueryParams(['bas' => '2026-12-14', 'son' => '2026-12-20'])->test(VisitReportPage::class);
        $table->assertSee('Göl Kıyısında')->assertDontSee('Eski Kitap')->filterTable('silinen', true)->assertSee('Eski Kitap')->resetTableFilters()
            ->filterTable('tur', 'sayfa')->assertCountTableRecords(0)->resetTableFilters()->sortTable('onceki', 'desc')->assertOk()
            ->searchTable('gol kiyi')->assertCountTableRecords(1)
            ->mountTableAction('ayrinti', "kitap:{$live->id}")->assertMountedActionModalSee(['Bu sayfaya sitenin neresinden geçmişler?', 'Panelde aç', 'Sitede gör', '50 sn']);
    }

    public function test_few_visits_are_not_overinterpreted(): void
    {
        $this->visit('/');
        $titles = implode(' | ', array_column(VisitReport::between(null, null)->findings(), 'baslik'));
        $this->assertStringContainsString('Sayılar henüz az', $titles);
        $this->assertStringNotContainsString('En hareketli', $titles);
        $this->assertSame([], VisitReport::between('2020-01-01', '2020-01-05')->findings());
    }

    public function test_excel_report_is_a_sound_workbook(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $live = $this->book(['title' => "=2+3 <b>&\"'\x07 😀", 'slug' => 'bir']);
        $gone = $this->book(['slug' => 'iki']);
        $this->fill($live->id, $gone->id);
        foreach ([['2026-12-14', '2026-12-20'], ['2025-12-21', '2026-12-20'], ['2024-01-01', '2024-01-05']] as $n => [$from, $to]) {
            $path = tempnam(sys_get_temp_dir(), 'rapor');
            (new VisitWorkbook(VisitReport::between($from, $to)))->save($path);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path, ZipArchive::CHECKCONS));
            [$all, $charts] = ['', 0];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertTrue((new DOMDocument)->loadXML($xml = $zip->getFromIndex($i)), $zip->getNameIndex($i));
                $charts += (int) preg_match('~charts/chart\d+\.xml$~', $zip->getNameIndex($i));
                $all .= $xml;
            }
            $zip->close();
            unlink($path);
            $this->assertStringContainsString('Ziyaret raporu', $all);
            $this->assertStringNotContainsString('<f>2+3', $all);
            $this->assertSame($n !== 2, str_contains($all, 'dinozor'));
            $n === 2 ? $this->assertSame(0, $charts) : $this->assertGreaterThanOrEqual(6, $charts);
        }
    }
}

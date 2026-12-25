<?php

namespace Tests\Feature;

use App\Enums\Stock;
use App\Filament\Pages\ClickReportPage;
use App\Models\BookSet;
use App\Models\ShopClick;
use App\Support\ClickReport;
use App\Support\ClickWorkbook;
use Carbon\CarbonImmutable;
use DOMDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;
use ZipArchive;

class BuyTest extends TestCase
{
    use MakesBooks;

    private const BROWSER = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/140'];

    public function test_click_is_counted_and_visitor_goes_to_the_shop(): void
    {
        $edition = $this->book(['title' => 'Cesur Ördek'], ['shop_url' => self::SHOP.'?renk=1#yorum', 'stock' => Stock::Preorder])->editions()->first();

        $this->get("/en/git/baski/{$edition->id}", self::BROWSER)
            ->assertRedirect(self::SHOP.'?renk=1&utm_source=destekcocuk&utm_medium=referral&utm_campaign=kitap#yorum')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $click = ShopClick::sole();
        $this->assertSame(['baski', $edition->id, 'Cesur Ördek – Türkçe', Stock::Preorder, 'en'], [$click->product_type, $click->product_id, $click->title, $click->stock, $click->locale]);
        $this->assertSame(['id', 'product_type', 'product_id', 'title', 'stock', 'price', 'list_price', 'locale', 'device', 'source', 'came_from', 'place', 'is_first', 'created_at'], $this->columns(), 'ziyaretçi bilgisi tutulmaz');

        // Art arda basış tek sayılır, yarım dakika sonra yeniden sayılır; robotlar sayılmaz
        $this->get("/git/baski/{$edition->id}", self::BROWSER)->assertRedirect();
        $this->get("/git/baski/{$edition->id}", ['User-Agent' => 'Googlebot/2.1'])->assertRedirect();
        $this->assertSame(1, ShopClick::count());
        $this->travel(31)->seconds();
        $this->get("/git/baski/{$edition->id}", self::BROWSER)->assertRedirect();
        $this->assertSame(2, ShopClick::count());
    }

    public function test_button_never_leads_anywhere_else(): void
    {
        foreach (['https://evil.com/destekdukkan.com', 'http://destekdukkan.com/a', 'https://destekdukkan.com@evil.com/a', 'https://destekdukkan.com.evil.com/a', 'javascript:alert(1)', 'https://destekdukkan.com/', null] as $url) {
            $edition = $this->book([], ['shop_url' => $url])->editions()->first();
            $this->get("/git/baski/{$edition->id}", self::BROWSER)->assertNotFound();
        }
        $this->get('/git/baski/'.$this->book([], ['stock' => Stock::SoldOut])->editions()->first()->id)->assertNotFound();
        $this->get('/git/baski/'.$this->book(['is_published' => false])->editions()->first()->id)->assertNotFound();
        $this->get('/git/baski/999999')->assertNotFound();
        $this->get('/git/media/1')->assertNotFound();
        $this->assertSame(0, ShopClick::count());

        $set = BookSet::create(['name' => 'Set', 'shop_url' => self::SHOP, 'is_published' => true]);
        $this->get("/git/set/{$set->id}", self::BROWSER)->assertRedirectContains('utm_campaign=set');
    }

    public function test_report_counts_by_day_and_product(): void
    {
        $this->travelTo('2026-12-20 15:00');
        $a = $this->book(['title' => 'Çok Tıklanan'])->editions()->first();
        $b = $this->book(['title' => '=Formül Kitap'])->editions()->first();
        $click = function ($e, string $at, string $locale = 'tr') {
            ShopClick::insert(['product_type' => 'baski', 'product_id' => $e->id, 'title' => $e->shopTitle(), 'stock' => 'in_stock', 'locale' => $locale, 'created_at' => $at]);
        };
        $click($a, '2026-12-20 00:00:00');
        $click($a, '2026-12-20 23:59:59', 'en');
        $click($a, '2026-12-14 12:00:00');
        $click($b, '2026-12-19 10:00:00');
        $click($a, '2026-12-13 23:59:59'); // önceki dönem

        $report = ClickReport::between('2026-12-14', '2026-12-20');
        $this->assertSame([4, 1, 0, 1], [$report->totals()['toplam'], $report->totals()['onceki'], $report->totals()['onsiparis'], $report->totals()['ingilizce']]);
        $this->assertSame([1, 0, 0, 0, 0, 1, 2], $report->series()->pluck('sayi')->all());
        $this->assertSame([3, 1], $report->products()->pluck('sayi')->all());
        $this->assertSame(75.0, $report->products()->first()['pay']);
        $this->assertCount(13, ClickReport::between('2025-12-20', '2026-12-20')->series());

        // Silinen kitap raporda adıyla kalır
        $b->book->delete();
        $report = ClickReport::between('2026-12-14', '2026-12-20');
        $this->assertTrue($report->products()->last()['silindi']);
        $this->assertSame('=Formül Kitap – Türkçe', $report->products()->last()['ad']);

        // Bozuk ve ters tarihler
        $this->assertSame(30, ClickReport::between('abc', '2026-99-99')->days());
        $this->assertTrue(ClickReport::between('2026-12-20', '2026-12-01')->from->lt(CarbonImmutable::parse('2026-12-20')));
        $this->assertTrue(ClickReport::between(null, '2099-01-01')->to->isToday());

        $this->asAdmin();
        $page = Livewire::withQueryParams(['bas' => '2026-12-14', 'son' => '2026-12-20'])->test(ClickReportPage::class)->assertOk()->assertSee('Çok Tıklanan')->assertSee('Silinmiş');
        $page->callAction('excel')->assertFileDownloaded('satin-al-raporu-2026-12-14-2026-12-20.xlsx');
        $page->call('preset', 90)->assertSet('from', '2026-09-22')->set('from', 'bozuk')->assertOk();
    }

    public function test_click_remembers_price_device_source_and_place(): void
    {
        $edition = $this->book([], ['price' => 120, 'list_price' => 150])->editions()->first();
        $path = "/git/baski/{$edition->id}";
        $phone = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148'];

        $this->post('/sayac', ['yol' => '/kitaplar', 'kaynak' => 'www.instagram.com'], $phone)->assertNoContent();
        $this->get("{$path}?y=alt&g=/kitaplar", $phone)->assertRedirect();
        $click = ShopClick::sole();
        $this->assertSame([120.0, 150.0, 'Telefon', 'Instagram', 'alt', 'sayfa:books.index', true], [(float) $click->price, (float) $click->list_price, $click->device, $click->source, $click->place, $click->came_from, (bool) $click->is_first]);

        // Aynı kişi aynı gün yeniden basınca tıklama sayılır, kişi sayılmaz
        $this->travel(31)->seconds();
        $this->get($path, $phone);
        $this->assertFalse((bool) ShopClick::latest('id')->first()->is_first);

        // Uydurma adres kaydedilmez, yönlendirme yine çalışır
        $this->travel(31)->seconds();
        foreach (['?g=https://evil.com/a', '?g[]=1&y[]=2', '?g='.str_repeat('a', 5000)] as $bad) {
            $this->travel(31)->seconds();
            $this->get($path.$bad, $phone)->assertRedirect();
            $last = ShopClick::latest('id')->first();
            $this->assertNull($last->came_from, $bad);
            $this->assertSame('ust', $last->place);
        }

        // Yöneticinin denemesi rapora karışmaz
        $count = ShopClick::count();
        $this->travel(31)->seconds();
        $this->asAdmin();
        $this->get($path, $phone)->assertRedirect();
        $this->assertSame($count, ShopClick::count());
    }

    public function test_report_explains_who_clicks_and_what_is_missed(): void
    {
        $this->travelTo('2026-12-20 15:00');
        $a = $this->book(['title' => 'Gözde Kitap'])->editions()->first();
        $b = $this->book(['title' => 'Bakılan Kitap'])->editions()->first();
        $rows = fn ($n, $x) => array_fill(0, $n, $x + ['product_type' => 'baski', 'product_id' => $a->id, 'title' => 'Gözde Kitap – Türkçe', 'stock' => 'in_stock', 'locale' => 'tr', 'price' => 100, 'list_price' => null, 'device' => 'Telefon', 'source' => 'Google', 'came_from' => 'sayfa:home', 'place' => 'ust', 'is_first' => 1, 'created_at' => '2026-12-18 20:30:00']);
        ShopClick::insert([...$rows(6, []), ...$rows(2, ['device' => 'Bilgisayar', 'is_first' => 0, 'list_price' => 150]), ...$rows(2, ['device' => null, 'source' => null, 'price' => null, 'came_from' => null, 'place' => null, 'is_first' => null])]);
        $day = '2026-12-18';
        DB::table('visit_counts')->insert([
            ['day' => $day, 'kind' => 'toplam', 'name' => 'site', 'views' => 200, 'visitors' => 100],
            ['day' => $day, 'kind' => 'adim', 'name' => 'urun', 'views' => 50, 'visitors' => 40],
            ['day' => $day, 'kind' => 'sayfa', 'name' => "kitap:{$a->book_id}", 'views' => 30, 'visitors' => 20],
            ['day' => $day, 'kind' => 'sayfa', 'name' => "kitap:{$b->book_id}", 'views' => 30, 'visitors' => 25],
        ]);
        $report = ClickReport::between('2026-12-14', '2026-12-20');

        $t = $report->totals();
        $this->assertEquals([10, 6, 2, 800, 2], [$t['toplam'], $t['kisi'], $t['indirimli'], $t['tutar'], $t['fiyatsiz']]);
        $this->assertSame(['Telefon' => 6, 'Bilgisayar' => 2], $report->split('cihaz')->pluck('sayi', 'ad')->all());
        $this->assertEqualsWithDelta(75, $report->split('cihaz')->first()['pay'], .01, 'Bilinmeyenler paya girmez');
        $this->assertSame(10, $report->hours()[4][20], 'Cuma 20.00');
        $this->assertSame(['Ana sayfa' => 8], $report->cameFrom()->pluck('sayi', 'ad')->all());
        $this->assertSame([100, 40, 6], [$report->funnel()['gelen'], $report->funnel()['bakan'], $report->funnel()['basan']]);
        $this->assertEqualsWithDelta(50, $report->products()->first()['oran'], .01);
        $this->assertSame(['Bakılan Kitap'], $report->untouched()->pluck('ad')->all());
        $this->assertSame(0, $report->only('baski', $b->id)->totals()['toplam']);
        $this->assertSame(10, $report->only('baski', $a->id)->totals()['toplam']);

        $this->asAdmin();
        $page = Livewire::withQueryParams(['bas' => '2026-12-14', 'son' => '2026-12-20'])->test(ClickReportPage::class)->assertOk()
            ->assertSee('Hangi cihazla?')->assertSee('Bakılan Kitap')->assertDontSee('Bu tarihlerde tıklama yok');
        $page->mountTableAction('ayrinti', 'baski-'.$a->id)->assertMountedActionModalSee('Her 100 bakışta');
        $page->unmountTableAction()->sortTable('sayi')->assertOk()->sortTable('sayi', 'desc')->assertOk()->filterTable('tur', 'Set')->assertDontSee('10 tıklama aldı,')->searchTable('gozde')->assertOk();
        // Tıklama olmayan aralık da açılır
        Livewire::withQueryParams(['bas' => '2024-01-01', 'son' => '2024-01-05'])->test(ClickReportPage::class)->assertOk()->callAction('excel')->assertFileDownloaded('satin-al-raporu-2024-01-01-2024-01-05.xlsx');
    }

    public function test_excel_report_is_a_sound_workbook(): void
    {
        $this->travelTo('2026-12-20 15:00');
        $e = $this->book(['title' => 'Kitap'])->editions()->first();
        // Bozuk harf, formül ve işaretler dosyayı bozmamalı
        foreach (['=2+3', "<b>&\"'\x07", 'Kitap 😀'] as $title) {
            ShopClick::insert(['product_type' => 'baski', 'product_id' => $e->id, 'title' => $title, 'stock' => 'in_stock', 'locale' => 'tr', 'device' => 'Telefon', 'source' => '=cmd', 'created_at' => '2026-12-18 20:30:00']);
        }
        foreach ([['2026-12-14', '2026-12-20'], ['2025-12-21', '2026-12-20'], ['2024-01-01', '2024-01-05']] as $n => [$from, $to]) {
            $path = tempnam(sys_get_temp_dir(), 'rapor');
            (new ClickWorkbook(ClickReport::between($from, $to)))->save($path);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path, ZipArchive::CHECKCONS));
            $all = '';
            $charts = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $xml = $zip->getFromIndex($i);
                $this->assertTrue((new DOMDocument)->loadXML($xml), $zip->getNameIndex($i));
                $charts += (int) preg_match('~charts/chart\d+\.xml$~', $zip->getNameIndex($i));
                $all .= $xml;
            }
            $zip->close();
            unlink($path);
            $this->assertStringContainsString('Tıklama listesi', $all);
            $this->assertStringNotContainsString('<f>2+3', $all);
            $this->assertStringNotContainsString('<f>cmd', $all);
            $n === 2 ? $this->assertSame(0, $charts) : $this->assertGreaterThanOrEqual(6, $charts);
        }
    }

    /** @return list<string> */
    private function columns(): array
    {
        return Schema::getColumnListing('shop_clicks');
    }
}

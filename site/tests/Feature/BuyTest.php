<?php

namespace Tests\Feature;

use App\Enums\Stock;
use App\Filament\Pages\ClickReportPage;
use App\Models\BookSet;
use App\Models\ShopClick;
use App\Support\ClickReport;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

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
        $this->assertSame(['id', 'product_type', 'product_id', 'title', 'stock', 'locale', 'created_at'], array_keys($click->getAttributes()), 'ziyaretçi bilgisi tutulmaz');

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
        $this->assertSame(['toplam' => 4, 'onsiparis' => 0, 'ingilizce' => 1, 'onceki' => 1], $report->totals());
        $this->assertSame([1, 0, 0, 0, 0, 1, 2], $report->series()->pluck('sayi')->all());
        $this->assertSame([3, 1], $report->products()->pluck('sayi')->all());
        $this->assertSame(75.0, $report->products()->first()['pay']);
        $this->assertCount(13, ClickReport::between('2025-12-20', '2026-12-20')->series());

        // Silinen kitap raporda adıyla kalır
        $b->book->delete();
        $this->assertTrue($report->products()->last()['silindi']);
        $this->assertSame('=Formül Kitap – Türkçe', $report->products()->last()['ad']);

        // Bozuk ve ters tarihler
        $this->assertSame(30, ClickReport::between('abc', '2026-99-99')->days());
        $this->assertTrue(ClickReport::between('2026-12-20', '2026-12-01')->from->lt(CarbonImmutable::parse('2026-12-20')));
        $this->assertTrue(ClickReport::between(null, '2099-01-01')->to->isToday());

        $this->asAdmin();
        $page = Livewire::withQueryParams(['bas' => '2026-12-14', 'son' => '2026-12-20'])->test(ClickReportPage::class)->assertOk()->assertSee('Çok Tıklanan')->assertSee('Silinmiş');
        $page->callAction('csv')->assertFileDownloaded('satin-al-2026-12-14-2026-12-20.csv', "\xEF\xBB\xBFÜrün;Tür;Tıklama;\"Payı (%)\"\n\"Çok Tıklanan – Türkçe\";Kitap;3;75,0\n\"'=Formül Kitap – Türkçe\";Kitap;1;25,0\n");
        $page->call('preset', 90)->assertSet('from', '2026-09-22')->set('from', 'bozuk')->assertOk();
    }
}

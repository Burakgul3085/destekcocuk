<?php

namespace Tests\Feature;

use App\Filament\Pages\VisitReportPage;
use App\Support\VisitReport;
use App\Support\Visits;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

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
        Livewire::test(VisitReportPage::class)->callAction('csv')->assertFileDownloaded();
        // Boş dönem bozulmaz
        $this->get('/yonetim/ziyaret-raporu?bas=2020-01-01&son=2020-01-07')->assertOk()->assertSee('Ziyaret raporu');
        $this->get('/yonetim/ziyaret-raporu?bas=yanlis&son=2099-99-99')->assertOk();
    }
}

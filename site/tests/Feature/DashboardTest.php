<?php

namespace Tests\Feature;

use App\Enums\Stock;
use App\Filament\Pages\Dashboard;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\Comment;
use App\Models\ShopClick;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Activity;
use App\Support\PanelSummary;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

/** Panelin açılış sayfası */
class DashboardTest extends TestCase
{
    use MakesContent;

    private function summary(int $days = 30): PanelSummary
    {
        return new PanelSummary(auth()->user(), $days);
    }

    private function visits(string $day, string $kind, string $name, int $visitors, ?int $views = null): void
    {
        DB::table('visit_counts')->insert(['day' => $day, 'kind' => $kind, 'name' => $name, 'visitors' => $visitors, 'views' => $views ?? $visitors]);
    }

    public function test_empty_site_shows_a_calm_page(): void
    {
        $this->asAdmin();
        $this->get('/yonetim')->assertOk()->assertSee('Bu dönemde henüz ziyaret yok')->assertSee('Henüz yayında kitap yok.')->assertDontSee('Son eklenen kitaplar</p>', false);
        $this->assertSame([0, 0, 0, 0], array_column($this->summary()->cards(), 'sayi'));
        $this->assertSame(0, $this->summary()->completeness()['toplam']);
        $this->get('/yonetim?gun=abc')->assertOk();
        $this->get('/yonetim?gun=-5')->assertOk()->assertSee('Son 30 gün');
    }

    public function test_numbers_follow_the_chosen_period(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $this->asAdmin();
        $book = $this->book(['title' => 'Göl Kıyısında']);
        foreach (['2026-12-20' => 5, '2026-12-10' => 7, '2026-12-01' => 2, '2026-11-05' => 4] as $day => $n) {
            $this->visits($day, 'toplam', 'site', $n, $n * 2);
            $this->visits($day, 'sayfa', "kitap:{$book->id}", $n);
        }
        $this->visits('2026-12-20', 'kaynak', 'Google', 5);
        ShopClick::insert(['product_type' => 'baski', 'product_id' => $book->editions()->first()->id, 'title' => 'Göl', 'stock' => 'in_stock', 'locale' => 'tr', 'created_at' => '2026-12-20 09:00:00']);
        Subscriber::create(['email' => 'okur@ornek.test', 'locale' => 'tr', 'status' => 'uye', 'consent' => 'x', 'source' => 'site', 'confirmed_at' => '2026-12-19 10:00:00']);
        Subscriber::create(['email' => 'bekleyen@ornek.test', 'locale' => 'tr', 'status' => 'bekliyor', 'consent' => 'x', 'source' => 'site']);

        $get = fn (int $days) => array_map(fn ($c) => [$c['sayi'], $c['onceki']], $this->summary($days)->cards());
        $this->assertSame([[14, 4], [28, 8], [1, 0], [1, 0]], $get(30));
        $this->assertSame([[5, 7], [10, 14], [1, 0], [1, 0]], $get(7));
        $this->assertSame(['ziyaretci' => 5, 'tiklama' => 1, 'gelen' => 0], $this->summary()->today());
        $this->assertSame([14, '1 Satın Al tıklaması'], [$this->summary()->topBooks()[0]['sayi'], $this->summary()->topBooks()[0]['alt']]);
        foreach ($this->summary()->cards() as $card) {
            $this->assertSame([30, $card['sayi']], [$card['seri']->count(), $card['seri']->sum('sayi')], $card['ad'].' çizgisi sayısıyla aynı olmalı');
        }

        $page = Livewire::test(Dashboard::class)->assertSee('En çok bakılan kitaplar')->assertSee('Arama motoru')->assertDontSee('Bu dönemde henüz ziyaret yok');
        $page->call('period', 7)->assertSet('days', 7)->assertSee('2 az');
        $page->call('period', 12345)->assertOk()->assertSee('10 fazla');
    }

    public function test_waiting_tasks_are_listed_and_finished_ones_are_ticked(): void
    {
        $this->travelTo('2026-12-20 12:00');
        $this->asAdmin();
        $names = fn () => collect($this->summary()->tasks()['isler'])->where('acil', false)->pluck('sayi', 'ad')->except('Çevirisi eksik içerik')->all();
        $book = $this->book(['released_on' => '2026-12-29'], ['stock' => Stock::Preorder]);
        $this->assertArrayNotHasKey('Çıkış günü gelen ön sipariş', $names());
        $this->assertContains('Yorumlar', $this->summary()->tasks()['tamam']);

        Comment::create(['commentable_type' => $book->getMorphClass(), 'commentable_id' => $book->id, 'name' => 'Ece', 'body' => 'Güzel', 'locale' => 'tr', 'status' => 'pending']);
        $this->travelTo('2026-12-29 09:00');
        $this->assertSame(1, $names()['Çıkış günü gelen ön sipariş']);
        $this->assertSame(1, $names()['Onay bekleyen yorum']);
        $this->assertNotContains('Yorumlar', $this->summary()->tasks()['tamam']);
        $this->get('/yonetim')->assertOk()->assertSee('Çıkış günü gelen ön sipariş')->assertSee('/yonetim/yorumlar', false);

        $book->delete();
        $this->assertArrayNotHasKey('Çıkış günü gelen ön sipariş', $names());
    }

    public function test_book_details_name_what_is_missing(): void
    {
        $this->asAdmin();
        $this->book(['title' => 'Tam Kitap'], ['isbn' => '9786051234567', 'price' => 100]);
        $this->book(['title' => 'Fiyatsız <b>Kitap</b>'], ['isbn' => null, 'price' => null, 'stock' => Stock::SoldOut]);
        $this->book(['title' => 'Taslak', 'is_published' => false]);
        $age = AgeGroup::create(['name' => ['tr' => '3-5 yaş', 'en' => 'Ages 3-5']]);
        $age->books()->attach(Book::pluck('id'));

        $rows = collect($this->summary()->completeness()['satirlar'])->keyBy('ad');
        $this->assertSame(2, $this->summary()->completeness()['toplam'], 'yayında olmayan sayılmaz');
        $this->assertSame(1, $rows['Fiyat']['sayi']);
        $this->assertSame('Fiyatsız <b>Kitap</b>', $rows['ISBN']['eksik'][0]['ad']);
        $this->assertSame(2, $this->summary()->ages()->firstWhere('ad', '3-5 yaş')['sayi']);
        $this->assertSame(['Satışta' => 1, 'Tükendi' => 1], $this->summary()->stock()->pluck('sayi', 'ad')->all());
        $this->assertSame([2, '1 tanesi yayında değil'], [$this->summary()->contents()[0]['sayi'], $this->summary()->contents()[0]['not']]);
        $this->get('/yonetim')->assertOk()->assertSee('Son eklenen kitaplar')->assertSee('Fiyatsız <b>Kitap</b>')->assertDontSee('Fiyatsız <b>Kitap</b>', false);
    }

    public function test_only_super_admin_sees_who_did_what(): void
    {
        $this->asAdmin();
        Activity::write('updated', 'gizli kalması gereken bir işi yaptı');
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'name' => 'Patron Kişi'])->fresh());
        $this->get('/yonetim')->assertOk()->assertSee('Son işlemler')->assertSee('gereken bir işi yaptı')->assertSee('Patron Kişi');
        $this->flushSession(); // başka biri, başka oturum
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true])->fresh());
        $this->assertNull($this->summary()->activity());
        $this->get('/yonetim')->assertOk()->assertDontSee('Son işlemler')->assertDontSee('gereken bir işi yaptı')->assertSee('Sitedeki içerik');
    }

    public function test_page_does_not_slow_down_with_more_books(): void
    {
        $this->asAdmin();
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/yonetim')->assertOk();

            return count(DB::getQueryLog());
        };
        for ($i = 0; $i < 3; $i++) {
            $this->book();
        }
        $count();
        $few = $count();
        for ($i = 0; $i < 9; $i++) {
            $this->book();
        }
        $this->assertLessThanOrEqual($few + 3, $count());
    }
}

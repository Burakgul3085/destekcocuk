<?php

namespace Tests\Feature;

use App\Filament\Pages\SceneEditor;
use App\Filament\Pages\SiteInfo;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Models\Book;
use App\Models\Person;
use App\Models\Series;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

/** İçerik çoğaldıkça sayfaların yavaşlamadığını denetler: veritabanına gidiş sayısı kayıt sayısıyla artmamalı */
class SpeedTest extends TestCase
{
    use MakesContent;

    private function fill(int $n): void
    {
        $series = Series::create(['name' => 'Seri '.uniqid(), 'is_published' => true]);
        for ($i = 0; $i < $n; $i++) {
            $book = $this->book(['series_id' => $series->id], ['front_id' => $this->cover([$i * 9 % 255, random_int(0, 255), random_int(0, 255)])->id]);
            $book->authors()->attach(Person::create(['name' => 'Kişi '.uniqid()]));
            $this->blogPost();
        }
    }

    private function queries(callable $do): int
    {
        Cache::flush();
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $do();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_public_pages_do_not_ask_more_as_content_grows(): void
    {
        $pages = ['/', '/en', '/kitaplar', '/seriler', '/yazarlar-cizerler', '/blog', '/toplu-alim', '/iletisim'];
        $count = fn () => array_combine($pages, array_map(fn ($p) => $this->queries(fn () => $this->get($p)->assertOk()), $pages));

        $this->fill(6);
        $few = $count();
        $this->fill(12);
        $many = $count();

        foreach ($pages as $page) {
            $this->assertLessThanOrEqual($few[$page], $many[$page], "{$page}: {$few[$page]} sorgudan {$many[$page]} sorguya çıktı");
        }
    }

    public function test_panel_screens_do_not_ask_more_as_content_grows(): void
    {
        $this->asSuper();
        $list = fn () => $this->queries(fn () => Livewire::test(ListBooks::class)->assertOk());

        $this->fill(3);
        $few = $list();
        $this->fill(6);
        $this->assertLessThanOrEqual($few, $list());

        $this->assertLessThan(60, $this->queries(fn () => Livewire::test(SceneEditor::class)->assertOk()));
        $this->assertLessThan(60, $this->queries(fn () => Livewire::test(SiteInfo::class)->assertOk()));
    }

    public function test_settings_are_read_once_but_a_change_is_seen_at_once(): void
    {
        $key = 'credit.phone';
        $this->assertLessThanOrEqual(1, $this->queries(function () use ($key) {
            for ($i = 0; $i < 50; $i++) {
                Settings::get($key);
            }
        }));

        $phone = fn (string $no) => Settings::save(['contact.phones' => [['no' => $no, 'ad' => ['tr' => null, 'en' => null]]]], 'telefonu değiştirdi');

        $phone('0212 111 22 33');
        $this->assertSame('0212 111 22 33', Settings::get('contact.phones')[0]['no']);
        $this->get('/iletisim')->assertSee('0212 111 22 33');

        $phone('0212 444 55 66');
        $this->get('/iletisim')->assertSee('0212 444 55 66')->assertDontSee('0212 111 22 33');
    }

    public function test_every_setting_reads_the_same_alone_and_together_even_when_emptied(): void
    {
        $this->assertNotNull(Settings::get('credit.email'));
        Settings::save(['credit.email' => null, 'credit.show' => false], 'deneme');

        $this->assertNull(Settings::get('credit.email'));
        $this->assertFalse(Settings::get('credit.show'));
        foreach (Settings::all() as $key => $value) {
            $this->assertSame($value, Settings::get($key), $key);
        }
        $this->assertNull(Settings::get('tanimsiz.ayar'));
    }

    public function test_preloaded_live_state_matches_the_asked_one(): void
    {
        $this->book();
        $this->book(['is_published' => false]);
        Book::create(['title' => 'Baskısız', 'is_published' => true]);

        foreach (Book::withExists('visibleEditions')->get() as $book) {
            $this->assertSame(Book::find($book->id)->isLive(), $book->isLive(), $book->title);
        }
    }
}

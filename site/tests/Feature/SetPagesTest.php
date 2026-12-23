<?php

namespace Tests\Feature;

use App\Filament\Resources\BookSets\Pages\EditBookSet;
use App\Models\BookSet;
use App\Models\User;
use App\Support\PageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

/** Setler: kitapçı rafı ve set sayfası */
class SetPagesTest extends TestCase
{
    use MakesBooks, RefreshDatabase;

    /** @param array<string, mixed> $data */
    private function set(array $books, array $data = []): BookSet
    {
        $set = BookSet::create($data + ['name' => 'Deneme Seti', 'price' => 150, 'is_published' => true]);
        $set->books()->attach(collect($books)->pluck('id'));

        return $set->fresh();
    }

    private function page(string $url): string
    {
        PageCache::flush();

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_shelf_shows_name_count_price_and_real_saving(): void
    {
        $this->set([$this->book(['title' => 'Mavi Kitap']), $this->book(['title' => 'Yeşil Kitap']), $this->book(['title' => 'Gizli Kitap', 'is_published' => false])]);
        $this->set([$this->book([], ['price' => null])], ['name' => 'Fiyatı Eksik Set']);
        $this->set([], ['name' => 'Taslak Set', 'is_published' => false]);
        $html = $this->page('/setler');

        foreach (['Deneme Seti', '2 kitaplık set', '150 TL', '50 TL kazanç', 'Mavi Kitap', 'Yeşil Kitap', 'Fiyatı Eksik Set'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Gizli Kitap', $html);
        $this->assertStringNotContainsString('Taslak Set', $html);
        $this->assertSame(1, substr_count($html, 'class="vkazanc"'), 'fiyatı eksik kitapta kazanç uydurulmaz');
    }

    public function test_no_sets_and_a_set_without_books_do_not_break(): void
    {
        $this->assertStringNotContainsString('data-vitrin', $this->page('/setler'));

        $set = $this->set([], ['name' => 'Boş <b>Set</b> "tırnak"', 'price' => null]);
        $this->assertStringContainsString('data-vitrin', $this->page('/setler'));
        $html = $this->page('/setler/'.$set->slug);
        $this->assertStringNotContainsString('<b>Set</b>', $html);
        $this->assertStringNotContainsString('data-takim', $html);
        $this->assertStringNotContainsString('kitap-veri', $html);
    }

    public function test_detail_page_calculates_and_lists_every_book(): void
    {
        $long = str_repeat('Uzun konu yazısı. ', 60);
        $books = [$this->book(['title' => 'Birinci', 'description' => ['tr' => $long, 'en' => null]], ['page_count' => 32]), $this->book(['title' => 'İkinci'], ['page_count' => 48]), $this->book(['title' => 'Gizli Kitap', 'is_published' => false])];
        $set = $this->set($books, ['list_price' => 300, 'isbn' => '9786050000000']);
        $this->set([$books[1]], ['name' => 'Öteki Set']);
        $html = $this->page('/setler/'.$set->slug);

        foreach (['toplam 80 sayfa', 'Tek tek alınca', '200 TL', 'Setle alınca', 'Kazancınız', '50 TL', 'ISBN 9786050000000', '32 sayfa', '48 sayfa', 'Diğer setler', 'Öteki Set', '/kitaplar/birinci', '/kitaplar/ikinci'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertSame(2, substr_count($html, '<article class="acikkitap"'));
        $this->assertStringNotContainsString('Gizli Kitap', $html);
        $this->assertStringNotContainsString(trim($long), $html, 'uzun konu kısaltılır');
        $this->assertStringNotContainsString('data-ac=', $html, 'iç sayfası olmayan kitapta içine bak düğmesi çıkmaz');
        $this->assertStringContainsString('Bought one by one', $this->page('/en/sets/'.$set->slug));
    }

    public function test_calculation_and_page_total_hide_when_something_is_missing(): void
    {
        $set = $this->set([$this->book([], ['page_count' => 32]), $this->book([], ['price' => null])]);
        $html = $this->page('/setler/'.$set->slug);
        $this->assertStringNotContainsString('class="hesap"', $html);
        $this->assertStringNotContainsString('toplam 32 sayfa', $html);

        $this->assertStringNotContainsString('Diğer setler', $html);

        $dear = $this->set([$this->book(), $this->book()], ['name' => 'Pahalı Set', 'price' => 900]);
        $this->assertStringNotContainsString('class="hesap"', $this->page('/setler/'.$dear->slug), 'set tek tek almaktan pahalıysa kazanç yazmaz');
    }

    public function test_boxed_choice_comes_from_the_panel_and_is_off_by_default(): void
    {
        $set = $this->set([$this->book()]);
        $this->assertFalse($set->boxed);
        $this->assertStringNotContainsString('vsahne kutulu', $this->page('/setler'));

        $this->actingAs(User::factory()->create(['is_active' => true]));
        Livewire::test(EditBookSet::class, ['record' => $set->getRouteKey()])->assertSee('Bu set kutulu satılıyor')->fillForm(['boxed' => true])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($set->fresh()->boxed);
        $this->app['auth']->forgetGuards();
        $this->assertStringContainsString('vsahne kutulu', $this->page('/setler'));
    }

    public function test_set_picture_is_shown_on_both_pages(): void
    {
        $cover = $this->cover();
        $set = $this->set([$this->book()], ['cover_id' => $cover->id]);
        $this->assertStringContainsString($cover->url(960), $this->page('/setler'));
        $this->assertStringContainsString('class="setfoto"', $this->page('/setler/'.$set->slug));
    }
}

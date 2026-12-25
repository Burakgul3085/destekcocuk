<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use App\Support\Blocks;
use App\Support\Settings;
use App\Support\Showcase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ShowcasePageTest extends TestCase
{
    use MakesContent, RefreshDatabase;

    private function both(?string $tr, ?string $en = null): array
    {
        return ['tr' => $tr, 'en' => $en];
    }

    private function block(string $type, array $parts, array $more = []): array
    {
        return ['type' => $type, 'data' => $more + ['baslik' => $this->both("Bölüm {$type}", "Section {$type}"), 'metin' => $this->both('Bölüm açıklaması'), 'parcalar' => $parts]];
    }

    private function showcase(array $body, array $data = []): Page
    {
        return $this->sitePage($data + ['slug' => 'biz', 'legal' => Showcase::LOOK, 'summary' => $this->both('Giriş yazısı', 'Opening words'), 'body' => $body]);
    }

    public function test_every_section_shows_what_the_panel_holds_in_both_languages(): void
    {
        $book = $this->book(['title' => 'Kapaklı Kitap']);
        Settings::save(['footer.brands' => [['ad' => 'Kardeş Yayınevi', 'adres' => 'https://example.com/', 'media_id' => null]]], 'deneme');
        $this->showcase([
            $this->block('kapakcik', [['ad' => $this->both('Soru bırakır', 'Leaves a question'), 'metin' => $this->both('Altındaki yazı'), 'resim' => 'soru', 'book_id' => $book->id]]),
            $this->block('adim', [['ad' => $this->both('Yazar', 'Writer'), 'metin' => $this->both('Cümleleri kurar'), 'resim' => 'kalem']]),
            $this->block('sayi', [['tur' => 'kitap', 'ad' => $this->both('kitap', 'books')], ['tur' => 'elle', 'deger' => '3–12', 'ad' => $this->both('yaş')], ['tur' => 'seri', 'ad' => $this->both('hiç seri yok')]]),
            $this->block('grup', [['yil' => $this->both('Bugün', 'Today'), 'ad' => $this->both('Çocuk kitapları'), 'metin' => $this->both(null)]], ['logolar' => true]),
            ['type' => 'dugme', 'data' => ['yazi' => $this->both('Kitaplar'), 'target' => 'sayfa:books.index']],
            ['type' => 'dugme', 'data' => ['yazi' => $this->both('Seriler'), 'target' => 'sayfa:series.index']],
        ]);

        $page = $this->get('/biz')->assertOk()->assertSee('Giriş yazısı')->assertSee('Soru bırakır')->assertSee('Altındaki yazı')->assertSee('/gorsel/tanitim/soru.webp', false)
            ->assertSee('href="'.lroute('books.show', $book->slug).'"', false)->assertSee('Cümleleri kurar')->assertSee('<b>1</b><span>kitap</span>', false)->assertSee('<b>3–12</b>', false)
            ->assertDontSee('hiç seri yok')->assertSee('<b>Bugün</b>', false)->assertSee('Kardeş Yayınevi');
        // Art arda gelen düğmeler tek sırada
        $this->assertSame(1, substr_count($page->getContent(), '<p class="dugmeler">'));

        $this->get('/en/biz')->assertOk()->assertSee('Opening words')->assertSee('Leaves a question')->assertSee('Altındaki yazı')->assertSee('<span>books</span>', false)->assertSee('<b>Today</b>', false);
    }

    public function test_empty_and_broken_parts_leave_no_trace(): void
    {
        $hidden = $this->book(['title' => 'Yayında Değil', 'is_published' => false]);
        $this->showcase([
            $this->block('kapakcik', [['ad' => $this->both('Kitapsız kapak'), 'resim' => '../../x', 'book_id' => $hidden->id], ['ad' => $this->both(null), 'metin' => $this->both('Adsız parça')], 'bozuk']),
            $this->block('adim', []), $this->block('sayi', [['tur' => 'elle', 'deger' => '', 'ad' => $this->both('Boş sayı')]]), $this->block('grup', [], ['logolar' => false, 'metin' => $this->both(null)]),
            ['type' => 'adim', 'data' => []], ['type' => 'grup'],
        ], ['summary' => null]);

        $this->get('/biz')->assertOk()->assertSee('Kitapsız kapak')->assertDontSee('Yayında Değil')->assertDontSee('../../x', false)->assertDontSee('Adsız parça')
            ->assertDontSee('Boş sayı')->assertDontSee('Bölüm adim')->assertDontSee('Bölüm sayi')->assertDontSee('Bölüm grup');

        // Hiç bölüm ve kitap yokken de açılır
        Page::query()->update(['body' => json_encode([])]);
        $hidden->forceDelete();
        cache()->flush();
        $this->get('/biz')->assertOk()->assertSee('popkitap', false);
    }

    public function test_written_text_never_runs_as_code(): void
    {
        $bad = '<script>alert(1)</script>';
        $this->showcase(collect(['kapakcik', 'adim', 'sayi', 'grup'])->map(fn ($type) => $this->block($type, [['tur' => 'elle', 'deger' => $bad, 'yil' => $this->both($bad), 'ad' => $this->both($bad), 'metin' => $this->both($bad), 'resim' => 'soru']], ['baslik' => $this->both($bad), 'metin' => $this->both($bad)]))->all(), ['summary' => $this->both($bad)]);

        $this->get('/biz')->assertOk()->assertDontSee($bad, false)->assertSee(e($bad), false);
    }

    public function test_sections_stay_off_other_pages_but_their_text_is_searchable(): void
    {
        $body = [$this->text('<p>Düz metin.</p>'), $this->block('adim', [['ad' => $this->both('Mürekkepçi'), 'metin' => $this->both('Kalemi doldurur')]])];
        $this->sitePage(['slug' => 'duz', 'body' => $body]);
        $this->sitePage(['slug' => 'yasal-duz', 'legal' => 'kalkan', 'body' => $body]);

        $this->get('/duz')->assertOk()->assertSee('Düz metin.')->assertDontSee('Kalemi doldurur');
        $this->get('/yasal-duz')->assertOk()->assertSee('Düz metin.')->assertDontSee('Kalemi doldurur');
        $this->assertStringContainsString('Mürekkepçi Kalemi doldurur', Blocks::plain($body, 'tr'));
    }

    public function test_the_panel_saves_the_sections_and_refuses_missing_parts(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $page = $this->sitePage(['slug' => 'biz', 'body' => []]);
        $form = fn (array $body) => Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['legal' => Showcase::LOOK, 'summary.tr' => 'Kısa giriş', 'body' => $body])->call('save');

        $form([$this->block('adim', [['ad' => $this->both('Editör'), 'metin' => $this->both('Yeniden okur'), 'resim' => 'duzelt']]), $this->block('sayi', [['tur' => 'elle', 'deger' => '3–12', 'ad' => $this->both('yaş')]])])->assertHasNoFormErrors();
        $this->get('/biz')->assertOk()->assertSee('Kısa giriş')->assertSee('Yeniden okur')->assertSee('<b>3–12</b>', false);

        $form([$this->block('adim', [['ad' => $this->both(null), 'resim' => 'yok-boyle']])])->assertHasFormErrors();
        $form([$this->block('sayi', [['tur' => 'elle', 'deger' => null, 'ad' => $this->both('yaş')]])])->assertHasFormErrors();
        $this->assertSame('Editör', $page->fresh()->body[0]['data']['parcalar'][0]['ad']['tr']);
    }
}

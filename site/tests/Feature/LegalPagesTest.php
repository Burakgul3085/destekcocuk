<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use App\Support\Health;
use App\Support\Legal;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\Concerns\MakesForms;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use MakesContent, MakesForms, RefreshDatabase;

    public function test_install_opens_the_three_pages_once_and_connects_them(): void
    {
        $this->assertCount(8, Legal::install());
        $this->assertSame([], Legal::install());

        $this->assertSame(['kvkk', 'gizlilik-politikasi', 'cerez-politikasi'], Page::published()->orderBy('id')->pluck('slug')->all());
        $this->assertSame(3, MenuItem::where('place', 'yasal')->count());
        $this->assertSame(Page::where('slug', 'kvkk')->value('id'), Settings::get('contact.privacy'));
        $this->assertSame(Page::where('slug', 'cerez-politikasi')->value('id'), Settings::get('stats.cookie_page'));

        // Altta üçü de var; adresleri açılıyor
        $this->get('/')->assertSee('href="/kvkk"', false)->assertSee('href="/gizlilik-politikasi"', false)->assertSee('href="/cerez-politikasi"', false);
    }

    public function test_install_never_overwrites_the_publishers_own_work(): void
    {
        $own = $this->sitePage(['slug' => 'kvkk', 'title' => ['tr' => 'Bizim metnimiz', 'en' => null], 'body' => [$this->text('<p>Avukatın onayladığı metin.</p>')]]);
        $sample = $this->sitePage(['slug' => 'gizlilik-politikasi', 'body' => [$this->text('<p>Örnek metin. Yayınevinin hukuk birimi onaylı metni panelden buraya yapıştırılacak.</p>')]]);
        $gone = $this->sitePage(['slug' => 'cerez-politikasi']);
        $gone->delete();
        Settings::save(['contact.privacy' => $sample->id], 'deneme');

        Legal::install();

        $this->assertSame('Bizim metnimiz', $own->fresh()->label());
        $this->assertNull($own->fresh()->legal);
        $this->assertSame('kilit', $sample->fresh()->legal);
        $this->assertTrue($gone->fresh()->trashed());
        $this->assertSame(3, Page::withTrashed()->count());
        $this->assertSame($sample->id, Settings::get('contact.privacy'));
    }

    public function test_every_link_and_heading_in_the_drafts_works_in_both_languages(): void
    {
        $this->contactForm();
        Legal::install();
        $seen = [];

        foreach (['', '/en'] as $prefix) {
            foreach (['kvkk', 'gizlilik-politikasi', 'cerez-politikasi'] as $slug) {
                $response = $this->get("{$prefix}/{$slug}")->assertOk()->assertHeaderMissing('Set-Cookie');
                $html = $response->getContent();
                $article = strstr(strstr($html, '<article class="yasal">'), '</article>', true);

                preg_match_all('~<li><a href="#(b-[a-z0-9-]+)">~', $article, $toc);
                $this->assertGreaterThan(5, count($toc[1]));
                $this->assertSame($toc[1], array_unique($toc[1]));
                foreach ($toc[1] as $id) {
                    $this->assertSame(1, substr_count($html, "id=\"{$id}\""), $id);
                }
                $this->assertStringContainsString('class="kisaca"', $article);
                $this->assertMatchesRegularExpression("~/{$slug}\"\s+aria-current=\"page\"~", $article);
                preg_match_all('~<a href="([^"#]+)"~', $article, $links);
                $seen = [...$seen, ...$links[1]];
            }
        }
        foreach (array_unique($seen) as $link) {
            $this->get($link)->assertOk();
        }
        $this->get('/en/kvkk')->assertSee('Personal data notice')->assertSee('In short')->assertDontSee('Kısaca');
        $this->get('/kvkk')->assertSee('<mark>[Şirket unvanı]</mark>', false)->assertSee('data-ad="Hukuki sebep"', false);
    }

    public function test_forms_and_newsletter_link_to_the_notice(): void
    {
        $this->contactForm();
        $this->get('/iletisim')->assertDontSee('>Aydınlatma metni</a>', false);
        Legal::install();

        foreach (['/iletisim', '/bulten'] as $path) {
            $this->get($path)->assertSee('/kvkk" target="_blank" rel="noopener">Aydınlatma metni</a>', false);
        }
    }

    public function test_panel_changes_the_look_and_the_summary(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SuperAdmin]));
        $page = $this->sitePage(['slug' => 'kullanim-kosullari', 'title' => ['tr' => 'Kullanım koşulları', 'en' => null], 'body' => [$this->text('<h2>Birinci</h2><p>Bir.</p><h2>Birinci</h2><p>İki.</p>')]]);
        $this->get('/kullanim-kosullari')->assertOk()->assertDontSee('class="yasal"', false);

        Livewire::test(EditPage::class, ['record' => $page->id])
            ->fillForm(['legal' => 'kilit', 'summary.tr' => "- İlk madde\n\n• <b>İkinci</b> madde\n", 'summary.en' => null])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/kullanim-kosullari')->assertOk()->assertSee('class="yasal"', false)->assertSee('gorsel/yasal/kilit.webp')
            ->assertSee('<span>İlk madde</span>', false)->assertSee('&lt;b&gt;İkinci&lt;/b&gt; madde', false)
            ->assertSee('id="b-birinci"', false)->assertSee('id="b-birinci-2"', false)
            ->assertDontSee('class="sekmeler"', false); // tek yasal sayfa varken sekme gerekmez

        Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['legal' => null])->call('save')->assertHasNoFormErrors();
        $this->get('/kullanim-kosullari')->assertOk()->assertDontSee('class="yasal"', false);

        Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['legal' => 'yok-boyle'])->call('save')->assertHasFormErrors(['legal']);
    }

    /** Tarayıcıdaki düzenleyici yalnız değişen harfin yerini, tablonun içindeki derin yoluyla gönderir */
    public function test_a_table_cell_can_be_changed_in_the_panel_editor(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SuperAdmin]));
        Legal::install();
        $page = Page::where('slug', 'kvkk')->first();

        $screen = Livewire::test(EditPage::class, ['record' => $page->id]);
        $block = array_key_first($screen->get('data.body'));
        $path = collect(Arr::dot($screen->get("data.body.{$block}.data.metin.tr")))->search('[Şirket unvanı]');
        $this->assertGreaterThan(5, substr_count((string) $path, '.'));
        $screen->set("data.body.{$block}.data.metin.tr.{$path}", 'Deneme Yayıncılık A.Ş.')->call('save')->assertHasNoFormErrors();

        $this->get('/kvkk')->assertSee('Deneme Yayıncılık A.Ş.')->assertDontSee('[Şirket unvanı]')->assertSee('data-ad="Hukuki sebep"', false)->assertSee('href="/cerez-politikasi"', false);
    }

    public function test_empty_and_odd_text_does_not_break_the_page(): void
    {
        $page = $this->sitePage(['slug' => 'deneme', 'legal' => 'kalkan', 'summary' => ['tr' => null, 'en' => null], 'body' => []]);
        $this->get('/deneme')->assertOk()->assertDontSee('class="kisaca"', false)->assertDontSee('class="icindekiler"', false);

        $long = str_repeat('uzun ', 60);
        $page->update(['body' => [$this->text(
            '<h2></h2><h2>A &amp; B &lt;script&gt;</h2><p>Köşeli [1] kalır, [<b>kalın</b>] kalır, [Doldurulacak yer] işaretlenir. 5 &lt; 6 “ğüşıöç”</p><h2>'.$long.'</h2><script>alert(1)</script>'
            .'<table><tr><th>Ad</th><th>Süre</th></tr><tr><td>x</td><td>y</td></tr></table><table><tr><th colspan="2">Birleşik</th></tr><tr><td>x</td><td>y</td></tr></table>'
        ), $this->text('<h2>A &amp; B &lt;script&gt;</h2><p>son</p>')]]);

        $html = $this->get('/deneme')->assertOk()->assertDontSee('<script>alert', false)
            ->assertSee('id="b-a-b-script"', false)->assertSee('id="b-a-b-script-2"', false)->assertSee('A &amp; B &lt;script&gt;</a>', false)
            ->assertSee('<mark>[Doldurulacak yer]</mark>', false)->assertDontSee('<mark>[1]</mark>', false)->assertSee('5 &lt; 6 “ğüşıöç”', false)->getContent();
        $this->assertSame(1, substr_count($html, 'class="kartli"'));

        $page->forceFill(['legal' => 'eski-cizim'])->save(); // tanınmayan görünüş normal sayfa olur
        $this->get('/deneme')->assertOk()->assertDontSee('class="yasal"', false);
    }

    public function test_panel_home_warns_until_the_gaps_are_filled(): void
    {
        $admin = User::factory()->create(['role' => Role::SuperAdmin]);
        $warnings = fn () => collect(Health::problems($admin))->pluck(0)->join('|');
        $this->assertStringNotContainsString('doldurulmamış', $warnings());

        Legal::install();
        $this->assertStringContainsString('“KVKK aydınlatma metni” sayfasında doldurulmamış 8 yer var', $warnings());

        $page = Page::where('slug', 'kvkk')->first();
        $body = $page->body;
        $body[0]['data']['metin']['tr'] = preg_replace('~\[[^\]]+\]~u', 'Dolu', $body[0]['data']['metin']['tr']);
        $page->update(['body' => $body]);
        $this->assertStringNotContainsString('doldurulmamış', $warnings());

        // Canlıda açık kalan hata ayrıntısı uyarısı da listede kalır
        $this->app['env'] = 'production';
        config(['app.debug' => true]);
        $this->assertStringContainsString('Sitede hata ayrıntıları açık', $warnings());
    }
}

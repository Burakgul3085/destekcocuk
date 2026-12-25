<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteInfo;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Support\Company;
use App\Support\Health;
use App\Support\Legal;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

/** Panelde bir kez yazılan şirket bilgileri yasal metinlere yerleşir */
class CompanyTest extends TestCase
{
    use MakesContent;

    private const FULL = [
        'company.name' => 'Deneme Yayıncılık A.Ş.', 'company.mersis' => '0123 4567 8901 2345', 'company.address' => 'Deneme Mah. No: 1 İstanbul',
        'company.kep' => 'deneme@hs01.kep.tr', 'company.email' => 'kvkk@ornek.test', 'company.host.tr' => 'Deneme Sunucu, Almanya', 'company.host.en' => 'Deneme Sunucu, Germany',
        'company.mailer.tr' => 'Deneme Posta, Türkiye', 'company.mailer.en' => null, 'company.retention.tr' => '30 gün', 'company.retention.en' => '30 days',
    ];

    private function gaps(): string
    {
        return collect(Health::problems(auth()->user()))->map(fn ($p) => $p[0].' '.$p[1].' '.($p[2] ?? ''))->filter(fn ($p) => str_contains($p, 'doldurulmamış'))->join('|');
    }

    public function test_every_place_in_the_drafts_has_a_field(): void
    {
        Legal::install();
        foreach (Company::PLACES as $key => $places) {
            $this->assertSame(['kvkk'], Company::pages($key)->pluck('slug')->all(), $key);
        }
        foreach (glob(database_path('yasal/*.html')) as $file) {
            preg_match_all('~\[\p{L}[^\[\]<>]+\]~u', file_get_contents($file), $found);
            $this->assertSame([], array_diff($found[0], array_merge(...array_values(Company::PLACES))), basename($file));
        }
    }

    public function test_saved_details_appear_in_both_languages_and_can_change_later(): void
    {
        $this->asAdmin();
        Legal::install();
        $body = Page::where('slug', 'kvkk')->first()->body;
        Page::query()->toBase()->update(['updated_at' => '2026-01-05 10:00:00']);
        $this->get('/kvkk')->assertSee('<mark>[Şirket unvanı]</mark>', false);
        $this->assertStringContainsString('doldurulmamış 8 yer', $this->gaps());
        $this->assertStringContainsString('/yonetim/site-bilgileri?tab=sirket', $this->gaps());

        Livewire::test(SiteInfo::class)->assertDontSee('hiçbir yasal sayfada')->fillForm(self::FULL)->call('save')->assertHasNoFormErrors()
            ->assertNotified();

        $this->get('/kvkk')->assertOk()->assertSee('Deneme Yayıncılık A.Ş.')->assertSee('0123 4567 8901 2345')->assertSee('Deneme Sunucu, Almanya')->assertSee('30 gün')->assertDontSee('<mark>', false);
        $this->get('/en/kvkk')->assertOk()->assertSee('Deneme Yayıncılık A.Ş.')->assertSee('Deneme Sunucu, Germany')->assertSee('30 days')->assertSee('Deneme Posta, Türkiye')->assertDontSee('<mark>', false);
        $this->assertSame('', $this->gaps());
        $this->assertEquals($body, Page::where('slug', 'kvkk')->first()->body, 'metnin kendisi değişmez');
        $this->assertTrue(Page::where('slug', 'kvkk')->first()->updated_at->isToday());
        $this->assertSame('2026-01-05', Page::where('slug', 'gizlilik-politikasi')->first()->updated_at->toDateString(), 'metni değişmeyen sayfanın tarihi değişmez');
        $this->assertStringContainsString('şirket bilgilerini', ActivityLog::latest('id')->first()->toJson(JSON_UNESCAPED_UNICODE));

        Livewire::test(SiteInfo::class)->assertFormSet(['company.name' => 'Deneme Yayıncılık A.Ş.'])->fillForm(['company.name' => 'Yeni Unvan Ltd. Şti.', 'company.kep' => ''])->call('save')->assertHasNoFormErrors();
        $this->get('/kvkk')->assertSee('Yeni Unvan Ltd. Şti.')->assertDontSee('Deneme Yayıncılık')->assertSee('<mark>[KEP adresi]</mark>', false);
        $this->assertStringContainsString('doldurulmamış 1 yer', $this->gaps());
    }

    public function test_site_and_company_are_saved_together_on_one_screen(): void
    {
        $this->asAdmin();
        Legal::install();
        Page::query()->toBase()->update(['updated_at' => '2026-01-05 10:00:00']);
        $this->get('/yonetim')->assertDontSee('sirket-bilgileri', false)->assertSee('Site ve şirket bilgileri');

        Livewire::test(SiteInfo::class)->fillForm(['site.name' => 'Yeni Site Adı', 'company.name' => 'Ortak Kayıt A.Ş.', 'company.host.tr' => 'Deneme Sunucu'])->call('save')->assertHasNoFormErrors();
        $this->get('/kvkk')->assertSee('Yeni Site Adı')->assertSee('Ortak Kayıt A.Ş.');

        // Yalnız site adı değişince yasal sayfanın tarihi oynamaz
        Page::query()->toBase()->update(['updated_at' => '2026-01-05 10:00:00']);
        Livewire::test(SiteInfo::class)->assertFormSet(['company.name' => 'Ortak Kayıt A.Ş.'])->fillForm(['site.name' => 'Başka Ad'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('2026-01-05', Page::where('slug', 'kvkk')->first()->updated_at->toDateString());
    }

    public function test_wrong_long_and_harmful_values(): void
    {
        $this->asAdmin();
        Legal::install();
        Livewire::test(SiteInfo::class)->fillForm(['company.mersis' => '12345', 'company.kep' => 'adres değil', 'company.email' => 'x', 'company.name' => str_repeat('a', 201)])->call('save')
            ->assertHasFormErrors(['company.mersis', 'company.kep', 'company.email', 'company.name']);
        $this->get('/kvkk')->assertSee('<mark>[Şirket unvanı]</mark>', false);

        Livewire::test(SiteInfo::class)->fillForm(['company.name' => '<script>alert(1)</script> & "Ortakları" $1 \\0', 'company.address' => '   '])->call('save')->assertHasNoFormErrors();
        $this->get('/kvkk')->assertOk()->assertDontSee('<script>alert(1)', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; &amp; ', false)->assertSee('$1 \\0', false)->assertSee('<mark>[Şirketin tebligat adresi]</mark>', false);
    }

    public function test_hand_written_text_is_respected(): void
    {
        $this->asAdmin();
        $this->sitePage(['slug' => 'kvkk', 'legal' => 'kalkan', 'summary' => ['tr' => 'Sorumlu: [Şirket unvanı]', 'en' => null], 'body' => [$this->text('<p>Avukatın metni. [Başka yer]</p>')]]);
        $plain = $this->sitePage(['slug' => 'duz', 'body' => [$this->text('<p>[KEP adresi]</p>')]]);
        Livewire::test(SiteInfo::class)->assertSee('hiçbir yasal sayfada [KEP adresi] yeri yok')->fillForm(['company.name' => 'Kısa A.Ş.', 'company.kep' => 'a@hs01.kep.tr'])->call('save')->assertHasNoFormErrors();
        $this->get('/kvkk')->assertSee('Sorumlu: Kısa A.Ş.')->assertSee('<mark>[Başka yer]</mark>', false);
        $this->get('/'.$plain->slug)->assertOk()->assertSee('[KEP adresi]');
        $this->assertStringContainsString('Diğer sayfalar bölümünden', $this->gaps()); // bu ekranda karşılığı olmayan yer
    }

    public function test_screen_is_closed_to_visitors(): void
    {
        $this->get('/yonetim/site-bilgileri')->assertRedirect('/yonetim/login');
        $this->asAdmin();
        $this->get('/yonetim/site-bilgileri')->assertOk()->assertSee('MERSİS numarası');
    }
}

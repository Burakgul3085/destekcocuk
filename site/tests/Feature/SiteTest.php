<?php

namespace Tests\Feature;

use App\Models\UiText;
use App\Support\Settings;
use App\Support\Texts;
use App\Support\Theme;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use MakesContent;

    public function test_pages_open_in_both_languages(): void
    {
        $this->withoutScene();
        $this->get('/')->assertOk()->assertSee('lang="tr"', false)->assertSee('Kitabımızı açmak üzereyiz')->assertSee('hreflang="en"', false);
        $this->get('/en')->assertOk()->assertSee('lang="en"', false)->assertSee('We are about to open our book')->assertDontSee('üzereyiz');
    }

    public function test_missing_page_is_friendly_and_in_the_right_language(): void
    {
        $this->get('/yok-boyle')->assertNotFound()->assertSee('Bu sayfa yüzüp gitmiş')->assertSee('noindex', false);
        $this->get('/en/nothing')->assertNotFound()->assertSee('This page has floated away');
    }

    public function test_error_page_works_without_database(): void
    {
        $html = view('errors.500')->render();
        $this->assertStringContainsString('Küçük bir aksilik oldu', $html);
        $this->assertStringNotContainsString('Settings', file_get_contents(resource_path('views/errors/500.blade.php')));
    }

    public function test_texts_settings_and_theme_come_from_the_panel(): void
    {
        $this->withoutScene();
        UiText::where('key', 'yakinda.baslik')->first()->update(['tr' => 'Merhaba <b>çocuklar</b>']);
        Settings::save(['site.name' => 'Ördek Kitap', 'theme.primary' => '#00AA55'], 'site bilgilerini');

        $this->get('/')->assertSee('Merhaba &lt;b&gt;çocuklar&lt;/b&gt;', false)->assertSee('Ördek Kitap')->assertSee('--ana:#00AA55', false);
        $this->get('/en')->assertSee('We are about to open our book');
    }

    public function test_chosen_fonts_reach_the_page_and_bad_colors_do_not(): void
    {
        $this->withoutScene();
        // Panel dışından bozuk değer yazılsa bile sayfanın stiline kod giremez
        Settings::save(['theme.heading_font' => 'baloo-2', 'theme.body_font' => 'nunito', 'theme.primary' => 'red}</style><script>alert(1)</script>', 'theme.ink' => '#12'], 'temayı');

        $css = Theme::css();
        $this->assertStringContainsString('--baslik:"Baloo 2"', $css);
        $this->assertStringContainsString('--metin:"Nunito"', $css);
        $this->assertStringContainsString('--ana:#FFB900', $css);
        $this->assertStringContainsString('--murekkep:#141C2B', $css);
        $this->get('/')->assertOk()->assertDontSee('alert(1)', false);

        Settings::save(['theme.heading_font' => 'olmayan'], 'temayı');
        $this->assertStringContainsString('--baslik:"Grandstander"', Theme::css());
    }

    public function test_favicon_address_points_to_the_icon(): void
    {
        $this->get('/favicon.ico')->assertRedirect(asset('ikon.svg'));
    }

    public function test_empty_english_falls_back_to_turkish(): void
    {
        Settings::save(['site.slogan' => ['tr' => 'Yalnız Türkçe', 'en' => null]], 'site bilgilerini');
        $this->get('/en')->assertSee('Yalnız Türkçe');
    }

    public function test_sync_keeps_edited_texts_and_removes_dead_ones(): void
    {
        UiText::where('key', 'yakinda.baslik')->first()->update(['tr' => 'Benim yazım']);
        UiText::query()->insert(['key' => 'eski.anahtar']);
        Texts::sync();

        $this->assertSame('Benim yazım', Texts::get('yakinda.baslik', 'tr'));
        $this->assertDatabaseMissing('ui_texts', ['key' => 'eski.anahtar']);
    }

    public function test_every_text_is_complete(): void
    {
        foreach (config('metinler') as $key => $text) {
            foreach (['group', 'label', 'tr', 'en'] as $part) {
                $this->assertNotSame('', trim($text[$part]), "{$key}.{$part}");
            }
        }
    }

    public function test_default_colors_are_readable(): void
    {
        foreach (['primary', 'deep', 'sea'] as $key) {
            $color = Settings::get("theme.{$key}");
            $this->assertGreaterThanOrEqual(4.5, Theme::contrast(Theme::textOn($color), $color), $key);
        }
    }

    public function test_security_headers(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        $scripts = collect(explode('; ', $csp))->first(fn ($p) => str_starts_with($p, 'script-src'));

        $this->assertStringNotContainsString('unsafe', $scripts);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue($this->get('/yok')->headers->has('Content-Security-Policy'));
    }
}

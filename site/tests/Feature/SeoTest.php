<?php

namespace Tests\Feature;

use App\Filament\Pages\SeoSettings;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Redirect;
use App\Support\Settings;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use MakesContent;

    private function jsonLd(string $html): array
    {
        preg_match('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true)['@graph'] ?? [];
    }

    public function test_robots_and_sitemap_list_only_published_pages_in_both_languages(): void
    {
        $book = $this->book(['title' => 'Göl Kıyısında']);
        $draft = $this->book(['title' => 'Taslak Kitap', 'is_published' => false]);
        $post = $this->blogPost();
        $hidden = $this->blogPost(['is_published' => false]);

        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /ara')->assertDontSee('yonetim')->assertSee('Sitemap: '.url('sitemap.xml'));

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml), 'Site haritası geçerli XML');
        $this->assertStringContainsString('<loc>'.url('kitaplar/'.$book->slug).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('en/books/'.$book->slug).'</loc>', $xml);
        $this->assertStringContainsString('hreflang="en" href="'.url('en/books/'.$book->slug).'"', $xml);
        $this->assertStringContainsString(url('blog/'.$post->slug), $xml);
        $this->assertStringNotContainsString($draft->slug, $xml);
        $this->assertStringNotContainsString($hidden->slug, $xml);
    }

    public function test_switching_off_indexing_hides_the_site_from_search_engines(): void
    {
        Settings::save(['seo.indexing' => false], 'deneme');

        $this->get('/robots.txt')->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap');
        $this->get('/')->assertSee('<meta name="robots" content="noindex">', false)->assertDontSee('rel="canonical"', false);
    }

    public function test_book_page_tells_google_and_social_apps_what_it_is(): void
    {
        $book = $this->book(['title' => 'Göl Kıyısında', 'description' => ['tr' => 'Küçük ördeğin büyük yolculuğu.', 'en' => null]], ['isbn' => '9786050000000', 'price' => 180, 'front_id' => $this->cover()->id]);
        $html = $this->get('/kitaplar/'.$book->slug)->assertOk()
            ->assertSee('<meta property="og:type" content="book">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('hreflang="x-default"', false)
            ->assertSee('<link rel="alternate" type="application/rss+xml"', false)->getContent();

        $graph = collect($this->jsonLd($html))->keyBy('@type');
        $this->assertSame('Göl Kıyısında', $graph['Book']['name']);
        $this->assertSame('9786050000000', $graph['Book']['isbn']);
        $this->assertSame('180.00', $graph['Book']['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $graph['Book']['offers']['availability']);
        $this->assertSame([1, 2, 3], array_column($graph['BreadcrumbList']['itemListElement'], 'position'));
        $this->assertArrayHasKey('Organization', $graph->all());
    }

    public function test_seo_title_and_description_come_from_the_panel(): void
    {
        $this->asAdmin();
        $book = $this->book(['title' => 'Göl Kıyısında']);
        Livewire::test(EditBook::class, ['record' => $book->id])
            ->fillForm(['seo' => ['title' => ['tr' => 'Ördek kitabı – 3 yaş', 'en' => null], 'description' => ['tr' => 'Okul öncesine sıcacık bir hikâye.', 'en' => '']]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['title' => ['tr' => 'Ördek kitabı – 3 yaş'], 'description' => ['tr' => 'Okul öncesine sıcacık bir hikâye.']], $book->fresh()->seo);

        auth()->logout();
        $this->get('/kitaplar/'.$book->slug)->assertSee('<title>Ördek kitabı – 3 yaş</title>', false)
            ->assertSee('<meta name="description" content="Okul öncesine sıcacık bir hikâye.">', false);
        // İngilizcesi boşsa Türkçesi kullanılır
        $this->get('/en/books/'.$book->slug)->assertSee('<title>Ördek kitabı – 3 yaş</title>', false);

        // Boş bırakılınca kitabın kendi adı döner
        $this->asAdmin();
        Livewire::test(EditBook::class, ['record' => $book->id])->fillForm(['seo' => ['title' => ['tr' => ' ', 'en' => null], 'description' => ['tr' => null, 'en' => null]]])->call('save');
        $this->assertNull($book->fresh()->seo);
    }

    public function test_changed_address_sends_old_links_to_the_new_one(): void
    {
        $book = $this->book(['title' => 'Göl Kıyısında']);
        $old = $book->slug;
        $book->update(['slug' => 'gol-kiyisinda-yeni']);

        $this->get("/kitaplar/{$old}")->assertStatus(301)->assertRedirect(url('kitaplar/gol-kiyisinda-yeni'));
        $this->get("/en/books/{$old}?ref=x")->assertStatus(301)->assertRedirect(url('en/books/gol-kiyisinda-yeni').'?ref=x');
        $this->assertSame(1, Redirect::where('path', "/kitaplar/{$old}")->value('hits'));

        // Eski ada geri dönülünce döngü olmaz
        $book->update(['slug' => $old]);
        $this->get("/kitaplar/{$old}")->assertOk();
        $this->get('/kitaplar/gol-kiyisinda-yeni')->assertStatus(301)->assertRedirect(url("kitaplar/{$old}"));

        // Kitap yayından kalkınca eski adres "bulunamadı" der
        $book->update(['is_published' => false]);
        $this->get('/kitaplar/gol-kiyisinda-yeni')->assertNotFound();
        $this->post('/kitaplar/gol-kiyisinda-yeni')->assertStatus(405);
    }

    public function test_redirects_can_be_added_by_hand(): void
    {
        $this->asAdmin();
        $post = $this->blogPost();
        Livewire::test(ManageRedirects::class)->callAction('create', ['path' => '/eski-blog/yazi-1/', 'target' => "yazi:{$post->id}"])->assertHasNoFormErrors();
        Livewire::test(ManageRedirects::class)->callAction('create', ['path' => 'https://kotu.com', 'target' => "yazi:{$post->id}"])->assertHasFormErrors(['path']);
        Livewire::test(ManageRedirects::class)->callAction('create', ['path' => '/eski-blog/yazi-1', 'target' => "yazi:{$post->id}"])->assertHasFormErrors(['path']);
        $this->get('/yonetim/yonlendirmeler')->assertOk()->assertSee('/eski-blog/yazi-1');

        auth()->logout();
        $this->get('/eski-blog/yazi-1')->assertStatus(301)->assertRedirect(url('blog/'.$post->slug));
    }

    public function test_search_console_code_and_rss_feed(): void
    {
        $this->asAdmin();
        Livewire::test(SeoSettings::class)->fillForm(['seo' => ['indexing' => true, 'verify' => '<meta name="google-site-verification" content="AbC123_xyz-987654" />']])->call('save')->assertHasNoFormErrors();
        $this->assertSame('AbC123_xyz-987654', Settings::get('seo.verify'));
        Livewire::test(SeoSettings::class)->fillForm(['seo' => ['verify' => '"><script>alert(1)</script>']])->call('save');
        $this->assertNull(Settings::get('seo.verify'));

        $post = $this->blogPost(['title' => ['tr' => 'Uyku & kitap <saati>', 'en' => null], 'published_at' => now()->subDay()]);
        $hidden = $this->blogPost(['is_published' => false]);
        auth()->logout();
        $xml = $this->get('/blog/rss')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('Uyku &amp; kitap &lt;saati&gt;', $xml);
        $this->assertStringNotContainsString($hidden->slug, $xml);
        $this->get('/en/blog/rss')->assertOk()->assertSee('<language>en</language>', false);
        $this->assertNotNull($post);
    }

    public function test_google_analytics_loads_only_with_an_id_and_asks_first(): void
    {
        $page = $this->get('/')->assertOk()->assertDontSee('class="cerez"', false);
        $this->assertStringNotContainsString('googletagmanager', $page->headers->get('Content-Security-Policy'));

        $this->asAdmin();
        Livewire::test(SeoSettings::class)->fillForm(['stats' => ['ga' => 'UA-123']])->call('save')->assertHasFormErrors(['stats.ga']);
        $cookies = $this->sitePage(['title' => ['tr' => 'Çerez politikası', 'en' => null]]);
        Livewire::test(SeoSettings::class)->fillForm(['stats' => ['ga' => 'G-AB12CD34EF', 'cookie_page' => $cookies->id]])->call('save')->assertHasNoFormErrors();

        auth()->logout();
        $page = $this->get('/kitaplar')->assertOk()->assertSee('class="cerez" hidden', false)->assertSee('{"id":"G-AB12CD34EF"}', false)
            ->assertSee('/'.$cookies->slug, false)->assertSee('Çerez tercihleri');
        // Google'ın dosyası sayfada yazılı değil; yalnız izin verilince yüklenir
        $this->assertStringNotContainsString('<script src="https://www.googletagmanager.com', $page->getContent());
        $this->assertStringContainsString('script-src \'self\' https://www.googletagmanager.com', $page->headers->get('Content-Security-Policy'));
        $this->get('/en/books')->assertSee('Cookie preferences');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use App\Support\Blocks;
use App\Support\Links;
use App\Support\Menus;
use App\Support\PageCache;
use App\Support\Settings;
use Illuminate\Support\Str;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use MakesContent;

    public function test_empty_site_has_no_broken_links_in_the_menu(): void
    {
        $this->get('/yazarlar-cizerler')->assertOk();
        $this->get('/blog')->assertOk()->assertSee('İlk yazı yakında burada');
        $this->assertSame(['Kitaplar', 'Toplu alım', 'İletişim'], array_column(Menus::items('ust'), 'ad'));
    }

    public function test_blog_list_shows_counts_featured_post_and_pages(): void
    {
        $kitchen = PostCategory::create(['name' => ['tr' => 'Mutfak', 'en' => 'Kitchen']]);
        $parents = PostCategory::create(['name' => ['tr' => 'Aileler', 'en' => 'Families']]);
        foreach (range(1, 10) as $i) {
            $this->blogPost(['title' => ['tr' => "Liste yazısı {$i}", 'en' => null], 'published_at' => now()->subDays($i), 'post_category_id' => $i <= 3 ? $kitchen->id : $parents->id]);
        }

        $html = $this->get('/blog')->assertOk()->assertSee('Okuma alışkanlığı, yeni kitaplar')->getContent();
        $this->assertMatchesRegularExpression('~Hepsi<span>10</span>.*Mutfak<span>3</span>.*Aileler<span>7</span>~s', $html);
        [$stand, $lines] = explode('class="askilar"', $html);
        $this->assertStringContainsString('Vakvak’ın Dergi Köşkü', $stand);
        $this->assertSame(1, substr_count($stand, 'class="dergi acilir tezgah"'));
        $this->assertMatchesRegularExpression('~acilir tezgah.*Liste yazısı 1<~s', $stand);
        // Sekiz yazı üç ipe 3 + 3 + 2 dizilir; her ipte bir dergi enine büyüktür
        $this->assertSame(['aski', 'aski', 'aski iki'], preg_match_all('~<div class="(aski(?: [a-z]+)?)"~', $lines, $m) ? $m[1] : []);
        $this->assertSame([8, 3], [preg_match_all('~class="dergi( genis)?"~', $lines), substr_count($lines, 'class="dergi genis"')]);
        $this->assertDoesNotMatchRegularExpression('~<article[^>]* style="[^"]*"[^>]* style=~', $html);

        $second = $this->get('/blog?sayfa=2')->assertOk()->assertSee('Liste yazısı 10')->getContent();
        $this->assertStringNotContainsString('data-kosk', $second, 'köşk yalnız ilk sayfada durur');
        $this->get('/blog/kategori/'.$kitchen->slug)->assertOk()->assertSee('Liste yazısı 3')->assertDontSee('Liste yazısı 4')->assertSee('Hepsi<span>10</span>', false);
        $this->get('/en/blog')->assertOk()->assertSee('Read the post')->assertSee('Kitchen<span>3</span>', false);
    }

    public function test_post_page_has_share_links_excerpt_and_back_link(): void
    {
        $post = $this->blogPost(['title' => ['tr' => 'Paylaşılan & yazı', 'en' => null], 'excerpt' => ['tr' => 'Kısa özet burada.', 'en' => null], 'author' => 'Ayşe Yazar']);
        $url = rawurlencode(url('/blog/'.$post->slug));

        $this->get("/blog/{$post->slug}")->assertOk()
            ->assertSee('Kısa özet burada.')->assertSee('Ayşe Yazar')->assertSee('Bu yazıyı paylaşın')->assertSee('Bütün yazılar')
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.$url, false)->assertSee('https://wa.me/?text='.rawurlencode('Paylaşılan & yazı').'%20'.$url, false)
            ->assertSee('data-adres="'.url('/blog/'.$post->slug).'"', false);

        $draft = $this->blogPost(['is_published' => false]);
        $this->get($draft->draftUrl())->assertOk()->assertDontSee('Bu yazıyı paylaşın');
    }

    public function test_lines_are_always_full_whatever_the_number_of_posts(): void
    {
        $expected = [1 => [], 2 => ['aski tek'], 3 => ['aski iki'], 4 => ['aski'], 5 => ['aski iki', 'aski iki'], 6 => ['aski', 'aski iki'], 7 => ['aski', 'aski'], 8 => ['aski', 'aski iki', 'aski iki']];
        foreach ($expected as $count => $lines) {
            $this->blogPost();
            PageCache::flush();
            preg_match_all('~<div class="(aski(?: [a-z]+)?)"~', $this->get('/blog')->assertOk()->getContent(), $m);
            $this->assertEqualsCanonicalizing($lines, $m[1], "{$count} yazı");
        }
    }

    public function test_post_page_lists_headings_books_and_the_next_post(): void
    {
        $category = PostCategory::create(['name' => ['tr' => 'Mutfak', 'en' => null]]);
        $book = $this->book(['title' => 'Yandaki Kitap']);
        [$old, $middle, $new] = collect([30, 20, 10])->map(fn ($days, $i) => $this->blogPost(['title' => ['tr' => ['Eski yazı', 'Ortanca yazı', 'Yeni yazı'][$i], 'en' => null], 'published_at' => now()->subDays($days)]))->all();
        $new->update(['post_category_id' => $category->id, 'body' => [
            $this->text('<h2>Köşeyi seçin</h2><p>Bir</p><ol><li>Kısa</li><li>Madde</li></ol><h2>Köşeyi seçin</h2><ol><li>'.str_repeat('Uzun madde ', 12).'</li><li>İki</li></ol>'),
            ['type' => 'alinti', 'data' => ['soz' => ['tr' => str_repeat('Uzun söz ', 20), 'en' => null]]],
            ['type' => 'kitap', 'data' => ['books' => [$book->id]]],
        ]]);

        $html = $this->get("/blog/{$new->slug}")->assertOk()
            ->assertSeeInOrder(['Bu yazıda', '<a href="#b-koseyi-secin">Köşeyi seçin</a>', '<a href="#b-koseyi-secin-2">', '<h2 id="b-koseyi-secin">', '<ol class="kisa">', '<h2 id="b-koseyi-secin-2">', '<ol class="uzun">', 'alinti uzunsoz', 'Yazıda geçen kitaplar', 'Yandaki Kitap'], false)->getContent();
        $next = fn (string $html) => preg_match('~class="detiket">Sıradaki yazı</p>\s*<h3[^>]*>([^<]+)~', $html, $m) ? $m[1] : null;
        $this->assertSame('Ortanca yazı', $next($html));
        $this->assertSame('Eski yazı', $next($this->get("/blog/{$middle->slug}")->getContent()));
        $this->assertSame('Yeni yazı', $next($this->get("/blog/{$old->slug}")->assertDontSee('Bu yazıda<')->assertDontSee('Yazıda geçen kitaplar')->getContent()), 'en eskiden sonra başa dönülür');

        Post::whereKeyNot($new->id)->update(['is_published' => false]);
        PageCache::flush();
        $this->get("/blog/{$new->slug}")->assertOk()->assertDontSee('Sıradaki yazı')->assertDontSee('Bunları da okuyun');
    }

    public function test_menu_fills_itself_and_follows_the_panel(): void
    {
        $this->blogPost();
        $this->assertSame(['Kitaplar', 'Blog', 'Toplu alım', 'İletişim'], array_column(Menus::items('ust'), 'ad'));
        $page = $this->sitePage();
        $item = MenuItem::create(['place' => 'ust', 'target' => "icerik:{$page->id}", 'label' => ['tr' => 'Biz', 'en' => null]]);
        $this->get('/')->assertSee('href="/hakkimizda"', false)->assertSee('>Biz<', false);

        $page->update(['slug' => 'biz-kimiz']);
        $this->get('/')->assertSee('href="/biz-kimiz"', false);
        $page->update(['is_published' => false]);
        $this->get('/')->assertDontSee('>Biz<', false);

        $item->update(['target' => 'adres', 'url' => 'https://destekdukkan.com/', 'label' => null]);
        $this->assertMatchesRegularExpression('~href="https://destekdukkan.com/"\s+target="_blank" rel="noopener"\s*>destekdukkan.com<~', $this->get('/')->getContent());
        $item->update(['url' => 'javascript:alert(1)']);
        $this->get('/')->assertDontSee('javascript:alert');
    }

    public function test_home_link_targets_survive_deletion(): void
    {
        $series = Series::create(['name' => 'Seri']);
        $this->book(['series_id' => $series->id]);
        $this->assertSame('/seriler/seri', Links::resolve("seri:{$series->id}")['adres']);
        $series->delete();
        $this->assertNull(Links::resolve("seri:{$series->id}"));
        foreach (['', 'kitap:', 'kitap:abc', 'olmayan:1', 'sayfa:admin', 'yas-sira:0', '::', 'adres'] as $bad) {
            $this->assertNull(Links::resolve($bad), $bad);
        }
    }

    public function test_people_have_a_page_only_when_allowed_and_published(): void
    {
        $writer = Person::create(['name' => 'Elif Örnek', 'bio' => ['tr' => "Birinci.\n\nİkinci <b>kalın</b>.", 'en' => null], 'quote' => ['tr' => 'Merhaba!', 'en' => 'Hello!']]);
        $translator = Person::create(['name' => 'Can Örnek']);
        Person::create(['name' => 'Kitapsız Biri']);
        $book = $this->book(['title' => 'Elif Kitabı']);
        $book->authors()->attach($writer);
        $book->editions()->first()->translators()->attach($translator);

        $this->get('/yazarlar-cizerler')->assertOk()->assertSee('Elif Örnek')->assertSee('Can Örnek')->assertDontSee('Kitapsız Biri');
        $this->get('/yazarlar-cizerler/elif-ornek')->assertOk()->assertSee('İkinci &lt;b&gt;kalın&lt;/b&gt;.', false)->assertSee('Elif Kitabı')->assertSee('Yazdığı kitaplar');
        $this->get('/yazarlar-cizerler/can-ornek')->assertOk()->assertSee('Çevirdiği kitaplar')->assertSee('Elif Kitabı');
        $this->get('/en/authors/elif-ornek')->assertOk()->assertSee('Hello!')->assertSee('Birinci.')->assertSee('Author');
        $this->get("/kitaplar/{$book->slug}")->assertSee('/yazarlar-cizerler/elif-ornek');

        $writer->update(['has_profile' => false]);
        $this->get('/yazarlar-cizerler/elif-ornek')->assertNotFound();
        $this->get("/kitaplar/{$book->slug}")->assertSee('kitaplar?kisi=elif-ornek');
        $book->update(['is_published' => false]);
        $this->get('/yazarlar-cizerler/can-ornek')->assertNotFound();
    }

    public function test_post_shows_every_kind_of_block(): void
    {
        $book = $this->book(['title' => 'Önerilen Kitap']);
        $hidden = $this->book(['title' => 'Gizli Kitap', 'is_published' => false]);
        $media = $this->cover();
        $post = $this->blogPost(['title' => ['tr' => 'Uzun yazı', 'en' => 'Long post'], 'cover_id' => $media->id, 'body' => [
            $this->text('<h2 id="b-baslik">Başlık</h2><p>Türkçe metin</p>', '<p>English text</p>'),
            ['type' => 'gorsel', 'data' => ['media_id' => $media->id, 'yazi' => ['tr' => 'Alt yazı', 'en' => null], 'genis' => true]],
            ['type' => 'gorsel', 'data' => ['media_id' => 99999]],
            ['type' => 'kitap', 'data' => ['books' => [(string) $book->id, (string) $hidden->id, '777']]],
            ['type' => 'alinti', 'data' => ['soz' => ['tr' => 'Güzel <i>söz</i>', 'en' => null], 'kim' => 'Biri']],
            ['type' => 'dugme', 'data' => ['target' => 'sayfa:books.index', 'yazi' => ['tr' => null, 'en' => null]]],
            ['type' => 'bilinmeyen', 'data' => []], ['type' => 'metin', 'data' => ['metin' => ['tr' => '<p></p>']]],
        ]]);

        $this->get("/blog/{$post->slug}")->assertOk()->assertSee('<h2 id="b-baslik">Başlık</h2><p>Türkçe metin</p>', false)->assertSee('Alt yazı')->assertSee('Önerilen Kitap')->assertDontSee('Gizli Kitap')->assertSee('Güzel &lt;i&gt;söz', false)->assertSee('class="dugme" href="/kitaplar"', false);
        $this->get("/en/blog/{$post->slug}")->assertOk()->assertSee('Long post')->assertSee('English text')->assertSee('Alt yazı')->assertDontSee('Türkçe metin');
        $this->assertNotEmpty($media->usages());
        $this->assertCount(5, Blocks::present($post->body));
    }

    public function test_dangerous_markup_never_reaches_the_page(): void
    {
        $post = $this->blogPost(['body' => [$this->text('<p onclick="x()">Temiz</p><script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">kötü</a><a href="https://ornek.com" target="_top">iyi</a><iframe src="//x"></iframe><p style="position:fixed">yapışık</p>')]]);
        $html = $this->get("/blog/{$post->slug}")->assertOk()->getContent();
        $body = substr($html, strpos($html, 'class="duzyazi"'), 600);
        foreach (['onclick', 'alert(', 'onerror', 'javascript:', '<iframe', 'position:fixed', '_top'] as $bad) {
            $this->assertStringNotContainsString($bad, $body);
        }
        $this->assertStringContainsString('href="https://ornek.com"', $body);
        $this->assertStringContainsString('rel="noopener"', $body);
    }

    public function test_drafts_open_only_with_the_private_link(): void
    {
        $post = $this->blogPost(['title' => ['tr' => 'Gizli yazı'], 'is_published' => false]);
        $page = $this->sitePage(['title' => ['tr' => 'Gizli sayfa'], 'is_published' => false]);
        foreach ([["/blog/{$post->slug}", $post->draftUrl()], ["/{$page->slug}", $page->draftUrl()]] as [$open, $draft]) {
            $this->get($open)->assertNotFound();
            $this->get("{$open}?signature=uydurma")->assertNotFound();
            $this->get($draft)->assertOk()->assertSee('Taslak: bu sayfa yayında değil')->assertSee('noindex', false);
            $this->get($open)->assertNotFound();
        }
        $this->get('/blog')->assertDontSee('Gizli yazı');
    }

    public function test_scheduled_post_appears_by_itself_when_its_time_comes(): void
    {
        $this->blogPost();
        $this->blogPost(['title' => ['tr' => 'Yarınki yazı'], 'published_at' => now()->addMinutes(30)]);
        $this->get('/blog')->assertDontSee('Yarınki yazı');
        $this->get('/blog/yarinki-yazi')->assertNotFound();
        $this->travel(29)->minutes();
        $this->get('/blog')->assertDontSee('Yarınki yazı');
        $this->travel(2)->minutes();
        $this->get('/blog')->assertSee('Yarınki yazı');
        $this->get('/blog/yarinki-yazi')->assertOk();
    }

    public function test_blog_categories_and_pages(): void
    {
        $category = PostCategory::create(['name' => ['tr' => 'Ebeveynlere', 'en' => 'For parents']]);
        PostCategory::create(['name' => ['tr' => 'Boş kategori', 'en' => null]]);
        foreach (range(1, 10) as $i) {
            $this->blogPost(['title' => ['tr' => "Yazı no {$i}."], 'post_category_id' => $i === 1 ? $category->id : null, 'published_at' => now()->subDays($i)]);
        }
        $this->get('/blog')->assertSee('Yazı no 9.')->assertDontSee('Yazı no 10.');
        $this->get('/blog?sayfa=2')->assertOk()->assertSee('Yazı no 10.');
        $this->get('/blog?sayfa=3')->assertNotFound();
        $this->get('/blog/kategori/ebeveynlere')->assertOk()->assertSee('Yazı no 1.')->assertDontSee('Yazı no 2.');
        $this->get('/en/blog/category/ebeveynlere')->assertOk()->assertSee('For parents');
        $this->get('/blog/kategori/bos-kategori')->assertNotFound();
        $this->get('/blog/kategori/yok')->assertNotFound();
    }

    public function test_panel_page_cannot_take_a_site_address(): void
    {
        $page = $this->sitePage(['title' => ['tr' => 'Blog']]);
        $this->assertSame('blog-sayfasi', $page->slug);
        $this->get('/blog-sayfasi')->assertOk()->assertSee('Biz kimiz?');
        $this->get('/en/blog-sayfasi')->assertOk();
        $this->get('/blog')->assertOk()->assertDontSee('Biz kimiz?');
    }

    public function test_footer_shows_only_what_is_entered(): void
    {
        $this->get('/blog')->assertDontSee('altsosyal', false)->assertDontSee('class="markalar"', false)->assertDontSee('altiletisim', false);
        $logo = $this->cover();
        Settings::save(['footer.social' => [['tur' => 'instagram', 'adres' => 'https://instagram.com/ornek'], ['tur' => 'uydurma', 'adres' => 'https://x.y']], 'footer.brands' => [['ad' => 'Kardeş Marka', 'media_id' => $logo->id, 'adres' => 'https://kardes.com'], ['ad' => 'Logosuz', 'media_id' => null, 'adres' => null]]], 'alt bilgiyi');
        $this->get('/blog')->assertSee('https://instagram.com/ornek')->assertDontSee('https://x.y')->assertSee('aria-label="Kardeş Marka"', false)->assertSee($logo->url(480))->assertSee('Logosuz');
        $this->assertContains('Grup markaları', Media::find($logo->id)->usages());
        $this->get('/blog')->assertSee('data-tur="instagram"', false)->assertSee('Destek Medya Grubu yayınevleri')->assertSee('Destek Medya Grubu’nun bir kuruluşudur.');
    }

    public function test_footer_sea_keeps_links_usable_and_decorations_silent(): void
    {
        $html = $this->get('/blog')->assertOk()->assertSee('aria-label="'.t('alt.vakvak').'"', false)->assertSee(t('alt.yukari'))->getContent();
        $footer = Str::after($html, '<footer class="altbilgi"');
        $this->assertStringContainsString('class="yukari" href="#"', $footer);
        $this->assertStringContainsString('<div class="dip" aria-hidden="true">', $footer);
        $this->assertStringContainsString('<div class="dipbitki" aria-hidden="true">', $footer);

        // çizimlerin hepsi yerinde, açıklamaları boş
        preg_match_all('~<img src="/(gorsel/[^"]+)" alt=""~', $footer, $m);
        $this->assertGreaterThan(10, count($m[1]));
        foreach (array_unique($m[1]) as $file) {
            $this->assertFileExists(public_path($file));
        }

        // menüde her bağlantının simgesi var; yan yana duranlar karışmaz
        $icons = array_column(Menus::items('alt'), 'simge', 'adres');
        $this->assertNotContains('', $icons);
        $this->assertSame(['kamyon', 'telefon'], [$icons['/toplu-alim'] ?? 'kamyon', $icons['/iletisim'] ?? 'telefon']);
        $this->get('/en/blog')->assertSee('Back to top')->assertSee('Make the duck dive');
    }

    public function test_footer_boxes_group_the_menu_and_show_full_contact_details(): void
    {
        $footer = fn (string $path = '/blog') => Str::between(html_entity_decode($this->get($path)->assertOk()->getContent()), '<div class="altust', '<div class="dipzemin"');
        MenuItem::where('place', 'alt')->forceDelete();
        $this->blogPost();
        foreach (['sayfa:posts.index', 'sayfa:contact'] as $target) {
            MenuItem::create(['place' => 'alt', 'target' => $target, 'is_visible' => true]);
        }
        $odd = MenuItem::create(['place' => 'alt', 'target' => 'adres', 'url' => 'https://ornek.com/katalog', 'label' => ['tr' => 'Katalog <b>', 'en' => 'Catalogue'], 'is_visible' => true]);
        $this->assertSame(['yayin', 'kurumsal', 'kurumsal'], MenuItem::where('place', 'alt')->orderBy('sort')->get()->map->headingKey()->all());

        Settings::save(['contact.phones' => [['no' => '0212 111 22 33', 'ad' => ['tr' => null, 'en' => null]]], 'contact.whatsapp' => '0545 111 22 33', 'contact.addresses' => [['adres' => 'Halkalı Cad., İstanbul', 'ad' => ['tr' => null, 'en' => null]]],
            'contact.week' => [1 => ['acik' => true, 'ac' => '09:00', 'kapa' => '18:00']]], 'deneme');
        $html = $footer();
        $this->assertStringContainsString('Yayınlar', $html);
        $this->assertStringContainsString('https://ornek.com/katalog', Str::after($html, 'Kurumsal'));
        $this->assertStringNotContainsString('Katalog <b></span>', $this->get('/blog')->getContent());
        foreach (['tel:+902121112233', 'https://wa.me/905451112233', 'data-saat=', '09.00 – 18.00', 'Yol tarifi al', 'Bize yazın', 'maps/dir/'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $this->assertStringContainsString('Publications', $en = $footer('/en/blog'));
        $this->assertStringContainsString('Write to us', $en);

        // panelden seçilen başlık geçerli; tek başlık kalınca başlık yazılmaz
        $odd->update(['heading' => 'yayin']);
        $this->assertStringContainsString('ornek.com/katalog', Str::before($footer(), 'id="alt-kurumsal"'));
        MenuItem::where('place', 'alt')->update(['heading' => 'yayin']);
        PageCache::flush();
        $this->assertStringNotContainsString('class="altgrup"', $footer());

        // girilmeyen bilgi yer kaplamaz
        Settings::save(['contact.week' => [], 'contact.hours' => ['tr' => null, 'en' => null], 'contact.whatsapp' => null, 'contact.addresses' => []], 'deneme');
        $html = $footer();
        foreach (['data-saat', 'WhatsApp', 'Yol tarifi al'] as $part) {
            $this->assertStringNotContainsString($part, $html);
        }
        $this->assertStringContainsString('tel:+902121112233', $html);
    }

    public function test_footer_shows_contact_and_the_developer_credit_from_the_panel(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Tasarım ve yazılım', $html);
        $this->assertStringContainsString('<b>Burak Gül</b>', $html);
        $this->assertStringContainsString('href="tel:+905426588530"', $html);
        $this->assertStringContainsString('href="mailto:burakgul3085@gmail.com"', $html);
        $this->assertStringContainsString('href="https://www.linkedin.com/in/burakgul1006/"', $html);
        $this->get('/en')->assertSee('Design &amp; development', false)->assertSee('All rights reserved.');

        Settings::save(['contact.phones' => [['no' => '0212 111 22 33', 'ad' => ['tr' => null, 'en' => null]]], 'contact.addresses' => [['adres' => "Halkalı Cad.\nİstanbul", 'ad' => ['tr' => null, 'en' => null]]], 'credit.email' => null, 'credit.linkedin' => null], 'deneme');
        $this->get('/blog')->assertSee('altiletisim', false)->assertSee('tel:+902121112233', false)->assertSee('Halkalı Cad., İstanbul')->assertSee('/iletisim#harita', false)
            ->assertDontSee('burakgul3085@gmail.com')->assertDontSee('linkedin.com/in/burakgul1006');

        Settings::save(['credit.show' => false], 'deneme');
        $this->get('/blog')->assertDontSee('Burak Gül')->assertDontSee('class="imza"', false);
    }

    public function test_neighbouring_blog_categories_never_share_a_colour(): void
    {
        $first = PostCategory::create(['name' => ['tr' => 'Ebeveynlere', 'en' => null]]);
        // Silinen kategoriler yüzünden numara atlasa da renk sıradaki yerden gelir
        PostCategory::query()->whereKey($first->id)->update(['id' => $first->id + 5]);
        $second = PostCategory::create(['name' => ['tr' => 'Çocuklara', 'en' => null]]);
        PostCategory::query()->whereKey($second->id)->update(['id' => $first->id + 11]);

        $tones = PostCategory::all()->map->tone();

        $this->assertCount(2, $tones->unique());
    }
}

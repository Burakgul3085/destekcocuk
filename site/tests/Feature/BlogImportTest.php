<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\BlogImport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class BlogImportTest extends TestCase
{
    use MakesContent;

    private const URL = 'https://destekdukkan.com/blog/cocuk-odasi-ve-okuma';

    private const UPLOADS = 'https://destekdukkan.com/blog/wp-content/uploads/2023/01/';

    private function wordpress(array $post = [], bool $brokenImage = false): void
    {
        $content = '<p>Çocuk odası <strong>okuma</strong> köşesiyle başlar.</p><p>&nbsp;</p>'
            .'<h1>Işık</h1><script>alert(1)</script>'
            .'<figure class="wp-block-image"><img src="'.self::UPLOADS.'oda-300x200.jpg" srcset="'.self::UPLOADS.'oda-300x200.jpg 300w, '.self::UPLOADS.'oda-1200x800.jpg 1200w" alt="Oda" /><figcaption>Kitaplık köşesi</figcaption></figure>'
            .'<div class="wp-block-group"><p style="color:red" onclick="x()">Gün ışığı <a href="https://ornek.com" onclick="y()">önemli</a>.</p></div>'
            .'<p><img src="https://kotu-site.com/iz.jpg" /></p>';
        $image = file_get_contents($this->picture(600, 400));

        Http::fake([
            'destekdukkan.com/blog/wp-json/*' => fn (Request $r) => ($r->data()['slug'] ?? null) !== 'cocuk-odasi-ve-okuma' ? Http::response([]) : Http::response([$post + [
                'link' => self::URL.'/', 'slug' => 'cocuk-odasi-ve-okuma', 'date_gmt' => '2021-12-23T09:00:00',
                'title' => ['rendered' => 'Çocuk Odası &#038; Okuma'], 'excerpt' => ['rendered' => '<p>Odayı kitapla kurmak [&hellip;]</p>'],
                'content' => ['rendered' => $content],
                '_embedded' => ['wp:featuredmedia' => [['source_url' => self::UPLOADS.'kapak.jpg']], 'wp:term' => [[['name' => 'Ebeveynlere']]], 'author' => [['name' => 'Ayşe Yazar']]],
            ]]),
            'destekdukkan.com/wp-json/*' => Http::response([], 404),
            self::UPLOADS.'oda-1200x800.jpg' => $brokenImage ? Http::response('', 404) : Http::response($image),
            self::UPLOADS.'kapak.jpg' => Http::response(file_get_contents($this->picture(800, 500, [200, 80, 40]))),
            '*' => Http::response('', 404),
        ]);
    }

    public function test_a_wordpress_post_arrives_as_a_draft_with_its_pictures(): void
    {
        PostCategory::create(['name' => ['tr' => 'Ebeveynlere', 'en' => 'For parents']]);
        $this->wordpress();
        $import = new BlogImport;
        $post = $import->import(self::URL);

        $this->assertFalse($post->is_published);
        $this->assertSame('Çocuk Odası & Okuma', $post->title['tr']);
        $this->assertSame('cocuk-odasi-ve-okuma', $post->slug);
        $this->assertNull($post->excerpt['tr'], 'WordPress’in yarım özeti alınmaz');
        $this->assertSame('2021-12-23', $post->published_at->toDateString());
        $this->assertSame('Ayşe Yazar', $post->author);
        $this->assertSame('Ebeveynlere', $post->category->name['tr']);
        $this->assertNotNull($post->cover_id);
        $this->assertSame(self::URL.'/', $post->source);

        $this->assertSame(['metin', 'gorsel', 'metin'], array_column($post->body, 'type'));
        $first = $post->body[0]['data']['metin']['tr'];
        $this->assertStringContainsString('<strong>okuma</strong>', $first);
        $this->assertStringContainsString('<h2>Işık</h2>', $first);
        $this->assertStringNotContainsString('script', $first);
        $this->assertStringNotContainsString('&nbsp;', $first);
        $picture = Media::find($post->body[1]['data']['media_id']);
        $this->assertSame(600, $picture->width, 'srcset’teki en büyük boy indirilir');
        $this->assertSame('Oda', $picture->alt['tr']);
        $this->assertSame('Kitaplık köşesi', $post->body[1]['data']['yazi']['tr']);
        $last = $post->body[2]['data']['metin']['tr'];
        $this->assertStringNotContainsString('onclick', $last);
        $this->assertStringNotContainsString('style', $last);
        $this->assertStringContainsString('href="https://ornek.com"', $last);

        // Başka sitedeki görsel indirilmez, uyarı verilir
        $this->assertSame(['iz.jpg'], $import->warnings);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'kotu-site.com'));
        // Taslak yayında görünmez
        $this->get('/blog/'.$post->slug)->assertNotFound();
    }

    public function test_the_same_post_is_not_imported_twice_and_other_sites_are_refused(): void
    {
        $this->wordpress();
        (new BlogImport)->import(self::URL);

        $this->assertThrows(fn () => (new BlogImport)->import(self::URL.'/'), RuntimeException::class, 'daha önce aktarılmış');
        $this->assertThrows(fn () => (new BlogImport)->import('https://kotu-site.com/blog/yazi'), RuntimeException::class, 'Yalnız destekdukkan.com');
        $this->assertThrows(fn () => (new BlogImport)->import('http://169.254.169.254/latest'), RuntimeException::class);
        $this->assertThrows(fn () => (new BlogImport)->import('https://destekdukkan.com/blog/olmayan-yazi?x=1'), RuntimeException::class, 'yazı bulunamadı');
        $this->assertSame(1, Post::count());
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '169.254'));
    }

    public function test_a_missing_picture_does_not_stop_the_post(): void
    {
        $this->wordpress(brokenImage: true);
        $import = new BlogImport;
        $post = $import->import(self::URL);

        $this->assertSame(['metin', 'metin'], array_column($post->body, 'type'));
        $this->assertContains('oda-1200x800.jpg', $import->warnings);
    }

    public function test_a_post_without_a_title_leaves_nothing_behind(): void
    {
        $this->wordpress(['title' => ['rendered' => '  ']]);
        $before = Media::count();

        $this->assertThrows(fn () => (new BlogImport)->import(self::URL), RuntimeException::class, 'başlığı');
        $this->assertSame(0, Post::count());
        $this->assertSame($before, Media::count());
    }

    public function test_panel_imports_several_addresses_and_explains_problems(): void
    {
        $this->asAdmin();
        $this->wordpress();
        Livewire::test(ListPosts::class)->callAction('import', ['urls' => "https://kotu-site.com/x\n".self::URL])->assertHasFormErrors(['urls']);
        Livewire::test(ListPosts::class)->callAction('import', ['urls' => str_repeat(self::URL."-a\n", 1).implode("\n", array_map(fn ($i) => self::URL."-{$i}", range(1, 11)))])->assertHasFormErrors(['urls']);
        $this->assertSame(0, Post::count());

        Livewire::test(ListPosts::class)->callAction('import', ['urls' => self::URL."\n\nhttps://destekdukkan.com/blog/olmayan"])->assertHasNoFormErrors()->assertNotified();
        $this->assertSame(1, Post::count());
        $this->assertFalse(Post::first()->is_published);
    }
}

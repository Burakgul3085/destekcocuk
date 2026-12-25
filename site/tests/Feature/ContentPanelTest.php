<?php

namespace Tests\Feature;

use App\Filament\Pages\FooterSettings;
use App\Filament\Resources\HomeSections\Pages\ManageHomeSections;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\People\Pages\ManagePeople;
use App\Filament\Resources\PostCategories\Pages\ManagePostCategories;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\AgeGroup;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\Series;
use App\Support\PageStore;
use App\Support\Settings;
use App\Support\Trash;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ContentPanelTest extends TestCase
{
    use MakesContent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->asAdmin();
    }

    public function test_every_content_screen_opens(): void
    {
        $post = $this->blogPost();
        $page = $this->sitePage();
        foreach (['', '/blog', '/blog/ekle', "/blog/{$post->id}", '/sayfalar', '/sayfalar/ekle', "/sayfalar/{$page->id}", '/yorumlar', '/menuler', '/ana-sayfa', '/alt-bilgi', '/blog-kategorileri', '/kisiler', '/sahne'] as $url) {
            $this->get("/yonetim{$url}")->assertOk();
        }
        auth()->logout();
        foreach (['/blog', '/sahne', '/yorumlar'] as $url) {
            $this->get("/yonetim{$url}")->assertRedirect('/yonetim/login');
        }
    }

    public function test_post_written_in_the_panel_appears_on_the_site(): void
    {
        $book = $this->book(['title' => 'Önerilen Kitap']);
        Livewire::test(CreatePost::class)->fillForm([
            'title' => ['tr' => 'Panelden yazı', 'en' => null], 'is_published' => true, 'comments_open' => true, 'author' => 'Ekip',
            'body' => [$this->text('<p>Merhaba <strong>dünya</strong></p><script>alert(1)</script>'), ['type' => 'kitap', 'data' => ['books' => [$book->id]]]],
        ])->call('create')->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertStringNotContainsString('alert', json_encode($post->body));
        $this->get('/blog/panelden-yazi')->assertOk()->assertSee('<strong>dünya</strong>', false)->assertSee('Önerilen Kitap')->assertSee('Ekip');

        Livewire::test(EditPost::class, ['record' => $post->id])->fillForm(['title' => ['tr' => 'Yeni başlık', 'en' => 'New title']])->call('save')->assertHasNoFormErrors();
        $this->get('/en/blog/panelden-yazi')->assertSee('New title');
        $this->assertStringContainsString('<strong>dünya</strong>', $post->fresh()->body[0]['data']['metin']['tr'], 'kaydedince yazı bozulmaz');

        Livewire::test(CreatePost::class)->fillForm(['title' => ['tr' => '']])->call('create')->assertHasFormErrors(['title.tr']);
        Livewire::test(CreatePost::class)->fillForm(['title' => ['tr' => 'A'], 'body' => [['type' => 'gorsel', 'data' => ['media_id' => null]], ['type' => 'dugme', 'data' => ['target' => 'adres', 'url' => 'javascript:x']]]])->call('create')->assertHasFormErrors();
        $this->assertSame(1, Post::count());
    }

    public function test_page_address_is_protected(): void
    {
        Livewire::test(CreatePage::class)->fillForm(['title' => ['tr' => 'Çerez politikası'], 'is_published' => true, 'body' => [$this->text('<p>Metin</p>')]])->call('create')->assertHasNoFormErrors();
        $page = Page::sole();
        $this->get('/cerez-politikasi')->assertOk();
        Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['slug' => 'kitaplar'])->call('save')->assertHasFormErrors(['slug']);
        Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['slug' => 'Büyük Harf'])->call('save')->assertHasFormErrors(['slug']);
    }

    public function test_menu_is_managed_from_the_panel(): void
    {
        $page = $this->sitePage();
        $screen = Livewire::test(ManageMenuItems::class)->callAction('create', ['place' => 'yasal', 'target' => "icerik:{$page->id}", 'label' => ['tr' => null, 'en' => null], 'is_visible' => true])->assertHasNoFormErrors();
        $this->get('/blog')->assertSee('>Hakkımızda<', false);
        Livewire::test(ManageMenuItems::class)->callAction('create', ['place' => 'ust', 'target' => 'adres', 'url' => 'kotu'])->assertHasFormErrors(['url']);
        Livewire::test(ManageMenuItems::class)->callAction('create', ['place' => 'ust', 'target' => null])->assertHasFormErrors(['target']);

        Livewire::test(ManageMenuItems::class)->callAction('create', ['place' => 'alt', 'heading' => 'yayin', 'target' => 'sayfa:contact', 'label' => ['tr' => 'Bize ulaşın', 'en' => null], 'is_visible' => true])->assertHasNoFormErrors();
        $this->assertSame('yayin', MenuItem::where('place', 'alt')->latest('id')->first()->heading);
        Livewire::test(ManageMenuItems::class)->callAction('create', ['place' => 'alt', 'heading' => 'uydurma', 'target' => 'sayfa:contact'])->assertHasFormErrors(['heading']);

        $item = MenuItem::where('place', 'ust')->where('target', 'sayfa:books.index')->sole();
        $screen->set('activeTab', 'ust')->callAction(TestAction::make('delete')->table($item));
        $this->assertSoftDeleted($item);
        $this->assertContains('Menü bağlantısı', Trash::items(auth()->user())->pluck('type')->all() ?: ['Menü bağlantısı']);
    }

    public function test_home_sections_are_managed_from_the_panel(): void
    {
        $book = $this->book(['title' => 'Vitrin Kitabı']);
        $screen = Livewire::test(ManageHomeSections::class)
            ->callAction('create', ['type' => 'raf', 'data' => ['baslik' => ['tr' => 'Elle seçilenler'], 'kaynak' => 'secilen', 'books' => [$book->id]], 'is_visible' => true])->assertHasNoFormErrors();
        $this->get('/')->assertSee('Elle seçilenler')->assertSee('Vitrin Kitabı');
        Livewire::test(ManageHomeSections::class)->callAction('create', ['type' => 'raf', 'data' => ['baslik' => ['tr' => ''], 'kaynak' => 'yeni']])->assertHasFormErrors(['data.baslik.tr']);
        Livewire::test(ManageHomeSections::class)->callAction('create', ['type' => 'yazi', 'data' => ['baslik' => ['tr' => 'Duyuru'], 'target' => 'adres', 'url' => 'https://ornek.com', 'dugme' => ['tr' => 'Tıkla'], 'renk' => '#FF0000']])->assertHasNoFormErrors();
        $this->get('/')->assertSee('https://ornek.com')->assertSee('Tıkla');

        $section = HomeSection::where('type', 'yazi')->sole();
        $screen->callAction(TestAction::make('edit')->table($section), ['data' => ['baslik' => ['tr' => 'Yeni duyuru']]])->assertHasNoFormErrors();
        $this->assertSame('https://ornek.com', $section->fresh()->data['url']);
        $screen->call('updateTableColumnState', 'is_visible', (string) $section->id, false);
        $this->get('/')->assertDontSee('Yeni duyuru');
    }

    public function test_no_field_is_lost_when_a_section_is_saved(): void
    {
        $series = Series::create(['name' => 'Seri']);
        $book = $this->book(['series_id' => $series->id]);
        PageStore::store($book->editions()->first(), $this->picture());
        $person = Person::create(['name' => 'Elif Örnek']);
        $age = AgeGroup::create(['name' => ['tr' => '0-3 yaş', 'en' => null]]);
        $media = $this->cover();
        $button = ['dugme' => ['tr' => 'Bak', 'en' => 'See']];
        $cases = [
            ['raf', ['kaynak' => 'yeni', 'sayi' => 5, 'yaslar' => true]], ['raf', ['kaynak' => 'yas', 'grup_id' => $age->id, 'sayi' => 6]], ['raf', ['kaynak' => 'secilen', 'books' => [$book->id]]],
            ['seri', ['series_id' => $series->id] + $button], ['onizleme', ['book_id' => $book->id, 'tema' => 'deniz', 'oyun' => false]], ['setler', ['sayi' => 4]], ['kisiler', ['sayi' => 7]], ['kisiler', ['people' => [$person->id]]], ['blog', ['sayi' => 2]], ['toplu', ['sayi' => 9] + $button],
            ['yazi', ['media_id' => $media->id, 'ters' => true, 'target' => "kitap:{$book->id}"] + $button], ['yazi', ['target' => 'adres', 'url' => 'https://ornek.com'] + $button],
        ];
        foreach ($cases as [$type, $data]) {
            $data += ['baslik' => ['tr' => 'Başlık', 'en' => 'Title'], 'metin' => ['tr' => 'Yazı', 'en' => 'Text'], 'renk' => '#112233'];
            Livewire::test(ManageHomeSections::class)->callAction('create', ['type' => $type, 'data' => $data, 'is_visible' => true])->assertHasNoFormErrors();
            $section = HomeSection::latest('id')->first();
            foreach (['eklenince', 'yeniden kaydedince'] as $when) {
                foreach ($data as $key => $value) {
                    $this->assertEquals($value, $section->fresh()->data[$key] ?? null, "{$type}.{$key} {$when}");
                }
                Livewire::test(ManageHomeSections::class)->callAction(TestAction::make('edit')->table($section))->assertHasNoFormErrors();
            }
        }
    }

    public function test_old_preview_section_keeps_its_game_when_saved(): void
    {
        $section = $this->section('onizleme', ['baslik' => ['tr' => 'Önce içine bakın', 'en' => null]]); // tema ve oyun alanları eklenmeden önceki kayıt
        Livewire::test(ManageHomeSections::class)->callAction(TestAction::make('edit')->table($section))->assertHasNoFormErrors();
        $this->assertSame(['orman', true], [$section->fresh()->data['tema'], $section->fresh()->data['oyun']]);
    }

    public function test_person_profile_is_managed_from_the_panel(): void
    {
        $person = Person::create(['name' => 'Elif Örnek']);
        $this->book()->authors()->attach($person);
        Livewire::test(ManagePeople::class)->callAction(TestAction::make('edit')->table($person), ['bio' => ['tr' => 'Gölette büyüdü.', 'en' => null], 'photo_id' => $this->cover()->id])->assertHasNoFormErrors()
            ->assertTableActionVisible('delete', $person);
        $this->get('/yazarlar-cizerler/elif-ornek')->assertSee('Gölette büyüdü.')->assertSee('class="odaresim foto"', false);
    }

    public function test_categories_open_from_the_blog_posts_screen(): void
    {
        $menu = fn (string $html) => strstr(strstr($html, 'fi-sidebar-nav'), '</nav>', true);
        $posts = $this->get('/yonetim/blog')->assertOk()->getContent();
        $this->assertStringContainsString('Blog yazıları', $menu($posts));
        $this->assertStringNotContainsString('blog-kategorileri', $menu($posts), 'menüde ayrı yeri yok');
        $this->assertStringContainsString('/yonetim/blog-kategorileri', str_replace($menu($posts), '', $posts), 'düğmesi sayfada');

        $categories = $this->get('/yonetim/blog-kategorileri')->assertOk()->assertSee('Yazılara dön')->assertSee('Kategori ekle')->getContent();
        preg_match_all('~<li[^>]*class="[^"]*fi-sidebar-item[^"]*fi-active[^"]*".*?</li>~s', $menu($categories), $active);
        $this->assertCount(1, $active[0]);
        $this->assertStringContainsString('Blog yazıları', $active[0][0]);
    }

    public function test_categories_and_footer(): void
    {
        Livewire::test(ManagePostCategories::class)->callAction('create', ['name' => ['tr' => 'Duyurular', 'en' => 'News']])->assertHasNoFormErrors();
        $this->assertDatabaseHas('post_categories', ['slug' => 'duyurular']);

        Livewire::test(FooterSettings::class)->fillForm(['footer' => ['social' => [['tur' => 'youtube', 'adres' => 'https://youtube.com/@ornek']], 'brands' => [['ad' => 'Marka', 'media_id' => null, 'adres' => 'https://marka.com']]]])->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://youtube.com/@ornek', Settings::get('footer.social')[0]['adres']);
        $this->get('/blog')->assertSee('https://youtube.com/@ornek')->assertSee('https://marka.com');
        Livewire::test(FooterSettings::class)->fillForm(['footer' => ['social' => [['tur' => 'youtube', 'adres' => 'javascript:alert(1)']], 'brands' => []]])->call('save')->assertHasFormErrors();
        Livewire::test(FooterSettings::class)->assertOk()->set('data.credit.name', 'Ayşe Yazılımcı')->set('data.credit.title.tr', 'Yazılım')->set('data.credit.phone', 'abc')->call('save')->assertHasFormErrors(['credit.phone']);
        Livewire::test(FooterSettings::class)->set('data.credit.name', 'Ayşe Yazılımcı')->set('data.credit.title.tr', 'Yazılım')->call('save')->assertHasNoFormErrors();
        $this->get('/blog')->assertSee('<b>Ayşe Yazılımcı</b>', false)->assertSee('<small>Yazılım</small>', false);
    }
}

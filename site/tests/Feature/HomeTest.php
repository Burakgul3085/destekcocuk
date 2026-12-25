<?php

namespace Tests\Feature;

use App\Filament\Pages\SceneEditor;
use App\Models\ActivityLog;
use App\Models\AgeGroup;
use App\Models\BookSet;
use App\Models\Form;
use App\Models\HomeSection;
use App\Models\Person;
use App\Models\Post;
use App\Models\SceneVersion;
use App\Models\Series;
use App\Support\Home;
use App\Support\Icons;
use App\Support\PageStore;
use App\Support\Scene;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use MakesContent;

    private function scene(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~id="sahne-veri">(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_ready_made_scene_opens_on_an_empty_site(): void
    {
        $this->get('/')->assertOk()->assertSee('<h1>Küçük kalpler için büyük hikâyeler</h1>', false)->assertSee('Yaşa göre seç')->assertDontSee('Serilere bak');
        $this->get('/en')->assertSee('<h1>Big stories for little hearts</h1>', false);
        $scene = $this->scene();
        $this->assertCount(3, $scene['sayfalar']);
        foreach ($scene['sayfalar'] as $page) {
            foreach ([...$page['parcalar'], ...$page['cevre'], ['u' => $page['baski']], ['u' => $page['dal']]] as $piece) {
                $this->assertFileExists(public_path($piece['u']));
            }
        }
        foreach (Scene::posters() as $file) {
            $this->assertFileExists(public_path($file));
        }
        $this->assertSame([], array_filter($scene['sayfalar'][1]['parcalar'], fn ($p) => isset($p['tabela'])), 'yaş grubu yokken tabelalı ağaç çizilmez');
    }

    public function test_age_trees_follow_the_age_groups(): void
    {
        foreach (['0-3 yaş', '3-5 yaş'] as $name) {
            $this->book()->ageGroups()->attach(AgeGroup::create(['name' => ['tr' => $name, 'en' => null]]));
        }
        cache()->flush();
        $trees = array_values(array_filter($this->scene()['sayfalar'][1]['parcalar'], fn ($p) => isset($p['tabela'])));
        $this->assertSame([['0-3 yaş', '/kitaplar?yas=0-3-yas'], ['3-5 yaş', '/kitaplar?yas=3-5-yas']], array_map(fn ($p) => [$p['yazi'], $p['href']], $trees));
        $this->get('/')->assertSee('<a href="/kitaplar?yas=3-5-yas"><i><img src="/gorsel/sahne/yas2.webp" alt="" width="46" decoding="async"></i><span>3-5 yaş</span></a>', false);
    }

    public function test_opening_buttons_carry_icons_chosen_in_the_panel(): void
    {
        $icon = fn (string $name) => preg_quote(Icons::svg($name), '~');
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<a class="sdugme" href="/kitaplar"\s*>'.$icon('kitap').'<span>Kitapları keşfet</span><i>~u', $html);
        $this->assertMatchesRegularExpression('~<button type="button" class="sdugme ikinci" data-git="1">'.$icon('yas').'<span>Yaşa göre seç</span></button>~u', $html);
        foreach (['Gölet' => 'ordek', 'Orman' => 'agac', 'Deniz' => 'dalga'] as $name => $default) {
            $this->assertMatchesRegularExpression('~<span>'.$name.'</span>'.$icon($default).'</button>~u', $html);
        }

        // panelden seçilen simge siteye geçer, tanınmayan değer yok sayılır
        $data = Scene::data();
        $data['sayfalar'][0]['simge'] = 'kalp';
        $data['sayfalar'][1]['simge'] = '"><script>';
        $data['sayfalar'][2]['simge'] = ['dalga'];
        Scene::save($data, $this->posters());
        $this->assertSame(['kalp', null, null], array_column(Scene::data()['sayfalar'], 'simge'));
        $html = $this->get('/en')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<span>Pond</span>'.$icon('kalp').'</button>~u', $html);
        $this->assertMatchesRegularExpression('~<span>Forest</span>'.$icon('agac').'</button>~u', $html);
        foreach (array_keys(Scene::ICONS) as $name) {
            $this->assertStringContainsString('<path', Icons::svg($name), $name);
        }
    }

    public function test_every_age_group_gets_a_card_with_a_tree(): void
    {
        foreach (range(1, 6) as $i) {
            $this->book()->ageGroups()->attach(AgeGroup::create(['name' => ['tr' => "Yaş {$i}", 'en' => null]]));
        }
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('~<li><a href="/kitaplar\?yas=yas-\d"><i><img src="/gorsel/sahne/(yas\d)\.webp"~', $html, $m);
        $this->assertSame(['yas1', 'yas2', 'yas3', 'yas4', 'yas1', 'yas2'], $m[1]);
    }

    public function test_old_opening_page_stays_when_nothing_is_shown(): void
    {
        $this->withoutScene();
        $this->get('/')->assertOk()->assertSee('Kitabımızı açmak üzereyiz');
        $this->section('yazi', ['baslik' => ['tr' => 'Merhaba dünya']]);
        $this->get('/')->assertSee('Merhaba dünya')->assertDontSee('açmak üzereyiz')->assertDontSee('sahne-veri')->assertSee('<h1 class="gizli">', false);
    }

    public function test_sections_show_content_in_panel_order_and_hide_when_empty(): void
    {
        $this->withoutScene();
        $age = AgeGroup::create(['name' => ['tr' => '0-3 yaş', 'en' => null]]);
        [$a, $b] = [$this->book(['title' => 'Aaa Kitabı'], ['front_id' => $this->cover()->id]), $this->book(['title' => 'Bbb Kitabı'])];
        $a->ageGroups()->attach($age);
        $a->authors()->attach(Person::create(['name' => 'Elif Örnek']));
        PageStore::store($a->editions()->first(), $this->picture());

        $made = collect(HomeSection::TYPES)->keys()->mapWithKeys(fn ($type) => [$type => $this->section($type, ['baslik' => ['tr' => "Bölüm {$type}", 'en' => null]])]);
        $made['raf']->update(['data' => ['baslik' => ['tr' => 'Seçilenler'], 'kaynak' => 'secilen', 'books' => [(string) $b->id, (string) $a->id]]]);
        $made['yazi']->update(['data' => ['baslik' => ['tr' => 'Yazı <i>bölümü</i>'], 'target' => 'sayfa:books.index', 'renk' => '#102030']]);
        $this->assertSame(['raf', 'onizleme', 'kisiler', 'toplu', 'bulten', 'yazi'], Home::sections()->pluck('tur')->all());
        $this->assertTrue(Home::isEmpty($made['blog']));
        $this->get('/')->assertSeeInOrder(['Seçilenler', 'Bbb Kitabı', 'Aaa Kitabı', 'Bölüm onizleme', 'Elif Örnek', 'Yazı &lt;i&gt;bölümü&lt;/i&gt;'], false)->assertSee('--r:#102030;--ru:#ffffff', false);

        $made['kisiler']->update(['is_visible' => false]);
        $made['yazi']->update(['sort' => 0]);
        $this->get('/')->assertDontSee('Elif Örnek</strong>', false)->assertSeeInOrder(['Yazı &lt;i&gt;', 'Seçilenler'], false);
        $made['toplu']->update(['is_visible' => false]); // kamyonun seçim listesi bütün kitapları gösterir, burada yalnız raf ölçülür
        $made['bulten']->update(['is_visible' => false]); // şişedeki mektupta en yeni kitap yazar
        $made['raf']->update(['data' => ['baslik' => ['tr' => 'Yaşa göre'], 'kaynak' => 'yas', 'grup_id' => $age->id]]);
        $this->get('/')->assertSee('Aaa Kitabı')->assertDontSee('Bbb Kitabı');
    }

    public function test_series_section_lists_its_books_for_the_floating_scene(): void
    {
        $this->withoutScene();
        $series = Series::create(['name' => 'Vakvak <b>Serisi</b>', 'color' => '#3DA5B8']);
        $age = AgeGroup::create(['name' => ['tr' => '3-5 yaş', 'en' => 'Ages 3-5']]);
        $second = $this->book(['title' => 'Vakvak İki', 'series_id' => $series->id, 'series_no' => 2]);
        $first = $this->book(['title' => 'Vakvak "Bir"', 'title_en' => 'Quackers One', 'series_id' => $series->id, 'series_no' => 1], ['front_id' => $this->cover()->id]);
        $first->ageGroups()->attach($age);
        $this->book(['title' => 'Vakvak Taslak', 'series_id' => $series->id, 'series_no' => 3, 'is_published' => false]);
        $section = $this->section('seri');

        $this->get('/')->assertOk()->assertDontSee('Vakvak Taslak')->assertDontSee('<b>Serisi</b>', false)
            ->assertSeeInOrder(['data-yuzen', '--t2:#3DA5B8', '2 kitaplık seri', 'Vakvak &lt;b&gt;Serisi', '2 kitabı gör', 'data-no="1" data-ad="Vakvak &quot;Bir&quot;"', '3-5 yaş', 'data-no="2"', 'class="kapaksiz">Vakvak İki', 'Ördeğe takla attır'], false)
            ->assertSee('href="'.lroute('books.show', $second->slug).'"', false);
        $this->get('/en')->assertSeeInOrder(['A series of 2 books', 'See 2 books', 'Quackers One', 'Ages 3-5']);

        // bölüme seçilen renk denizi de değiştirir; bozuk sıra numaraları 1'den yeniden sayılır
        $section->update(['data' => ['renk' => '#CC4466', 'baslik' => ['tr' => 'Denizde macera']]]);
        $second->update(['series_no' => 1]);
        $this->get('/')->assertSeeInOrder(['--r:#CC4466', '--t2:#CC4466', 'Denizde macera', 'data-no="1"', 'data-no="2"'], false);

        // uzun seride sahneye en çok 12 kitap girer, düğme hepsini söyler
        foreach (range(3, 14) as $no) {
            $this->book(['title' => "Vakvak {$no}", 'series_id' => $series->id, 'series_no' => $no]);
        }
        $html = $this->get('/')->assertSee('14 kitabı gör')->getContent();
        $this->assertSame(12, substr_count($html, 'class="yuzenkapak"'));
    }

    public function test_sets_open_as_gift_boxes_and_show_only_a_real_saving(): void
    {
        $this->withoutScene();
        $first = $this->book(['title' => 'Vakvak Bir'], ['price' => 180]);
        $second = $this->book(['title' => 'Vakvak İki'], ['price' => 195.5]);
        $draft = $this->book(['title' => 'Vakvak Taslak', 'is_published' => false], ['price' => 500]);
        $set = BookSet::create(['name' => 'Vakvak <b>Seti</b>', 'name_en' => 'Quackers Set', 'price' => 300, 'list_price' => 400, 'color' => '#3DA5B8', 'is_published' => true]);
        $set->books()->attach([$first->id, $second->id, $draft->id]);
        $this->section('setler');

        // taslak kitap kutuya girmez, kazanca da sayılmaz: 180 + 195,50 - 300
        $this->get('/')->assertOk()->assertDontSee('Vakvak Taslak')->assertDontSee('<b>Seti</b>', false)
            ->assertSeeInOrder(['data-hediye', '--t2:#3DA5B8', 'data-ad="Vakvak Bir"', 'data-ad="Vakvak İki"', 'aria-expanded="false"', 'Seti&lt;/b&gt; kutusunu aç', '<b>75,50 TL</b> kazanç', '2 kitaplık set', '300 TL', 'Seti incele'], false)
            ->assertSee('href="'.lroute('sets.show', $set->slug).'"', false);
        $this->get('/en')->assertSeeInOrder(['Open the box of Quackers Set', '75.50 TL', 'saved', 'Set of 2 books', 'See the set']);

        // kazanç yoksa, setin ya da bir kitabın fiyatı bilinmiyorsa rozet çıkmaz
        $set->update(['price' => 375.5]);
        $this->get('/')->assertSee('375,50 TL')->assertDontSee('class="hkazanc"', false);
        $set->update(['price' => null]);
        $this->get('/')->assertSee('data-hediye', false)->assertDontSee('class="hkazanc"', false);
        $set->update(['price' => 100]);
        $second->editions()->first()->update(['price' => null]);
        $this->get('/')->assertSee('100 TL')->assertDontSee('class="hkazanc"', false);

        // görseli olan setin kutusundan kitaplar yerine o görsel çıkar; kitapsız set de açılır
        $set->update(['cover_id' => $this->cover()->id]);
        $this->get('/')->assertSee('class="hkitap gorsel"', false)->assertDontSee('data-ad="Vakvak Bir"', false);
        $set->update(['cover_id' => null]);
        $set->books()->detach();
        $this->get('/')->assertOk()->assertSee('data-hediye', false)->assertDontSee('kitaplık set');
    }

    public function test_people_live_in_a_house_whose_windows_introduce_them(): void
    {
        $this->withoutScene();
        $books = collect(range(1, 5))->map(fn ($no) => $this->book(['title' => "Kitap {$no}"]));
        $draft = $this->book(['title' => 'Taslak Kitap', 'is_published' => false]);
        $writer = Person::create(['name' => 'Elif <b>Örnek</b>', 'quote' => ['tr' => 'Önce ördeği duydum.', 'en' => 'I heard the duck first.'], 'has_profile' => true]);
        $books->each(fn ($book) => $book->authors()->attach($writer, ['role' => 'author']));
        $books[0]->authors()->attach($writer, ['role' => 'illustrator']);
        $draft->authors()->attach($writer, ['role' => 'author']);
        $quiet = Person::create(['name' => 'Can Sessiz', 'photo_id' => $this->cover()->id, 'has_profile' => true]);
        $books[1]->authors()->attach($quiet, ['role' => 'illustrator']);
        $hidden = Person::create(['name' => 'Profili Kapalı', 'has_profile' => false]);
        $books[2]->authors()->attach($hidden, ['role' => 'author']);
        $section = $this->section('kisiler');

        $html = $this->get('/')->assertOk()->assertDontSee('<b>Örnek</b>', false)->assertDontSee('Taslak Kitap')->assertDontSee('Profili Kapalı')
            ->assertSeeInOrder(['data-ev', '--sutun:2', 'data-rol="yazar cizer"', 'aria-expanded="false"', 'Örnek&lt;/b&gt;: odanın ışığını yak', 'Yazar, Çizer', 'Önce ördeği duydum.', 'aria-label="Kitap 1"', 'Odasına gir',
                'data-rol="cizer"', 'class="pencere foto"', 'Merhaba, ben Can Sessiz!', 'aria-label="Kitap 2"', 'Pencerelere dokun, ışıkları yak', 'Bütün ışıkları yak'], false)
            ->assertSee('href="'.$writer->url().'"', false)->getContent();
        // iki görevli kitap bir kez, en çok dört kapak: 4 + 1
        $this->assertSame(5, substr_count($html, 'class="balkitap"'));
        $this->get('/en')->assertSeeInOrder(['switch on the light', 'Author, Illustrator', 'I heard the duck first.', 'Visit the room', 'Hello, I am Can Sessiz!', 'Switch on all lights']);

        // panelde seçilen kişi ve sıra geçerlidir
        $section->update(['data' => ['people' => [(string) $quiet->id]]]);
        $this->get('/')->assertSee('Can Sessiz')->assertSee('--sutun:1', false)->assertDontSee('Önce ördeği duydum.');
    }

    public function test_blog_section_puts_the_newest_post_in_the_big_card(): void
    {
        $this->withoutScene();
        $post = fn (int $no, array $more = []) => Post::create(['title' => ['tr' => "Yazı {$no}", 'en' => "Post {$no}"], 'body' => ['tr' => '<p>Metin</p>', 'en' => '<p>Text</p>'], 'is_published' => true, 'published_at' => now()->subDays(20 - $no), ...$more]);
        $post(1, ['title' => ['tr' => 'Yazı <b>bir</b>', 'en' => 'Post one']]);
        $section = $this->section('blog', ['sayi' => 7]);

        // tek yazı: yalnız büyük kart
        $this->get('/')->assertOk()->assertSee('class="kosekart tek"', false)->assertSee('Yazı &lt;b&gt;bir&lt;/b&gt;', false)->assertDontSee('class="koseyan', false)->assertDontSee('class="kosealt"', false);

        foreach (range(2, 5) as $no) {
            $post($no);
        }
        $post(6, ['title' => ['tr' => 'Taslak yazı', 'en' => null], 'is_published' => false]);
        $html = $this->get('/')->assertDontSee('Taslak yazı')
            ->assertSeeInOrder(['data-kose', 'class="kosekart"', 'class="ykart onde"', 'Yazı 5', 'Yazıyı oku', 'class="koseyan"', 'Yazı 4', 'Yazı 3', 'class="kosealt"', 'Yazı 2', 'Yazı &lt;b&gt;bir', 'Bütün yazılar'], false)->getContent();
        $this->assertSame(1, substr_count($html, 'class="ykart onde"'));
        $this->get('/en')->assertSeeInOrder(['Post 5', 'Read the post', 'Post 4', 'All posts']);

        // panelde seçilen sayı geçerlidir
        $section->update(['data' => ['sayi' => 3]]);
        $this->get('/')->assertSee('Yazı 3')->assertDontSee('Yazı 2')->assertDontSee('class="kosealt"', false);
    }

    public function test_bulk_section_lets_visitors_load_books_for_the_quote_form(): void
    {
        $this->withoutScene();
        $form = Form::findOrFail(Settings::get('bulk.form'));
        $section = $this->section('toplu', ['baslik' => ['tr' => 'Bir kamyon hikâye', 'en' => null]]);

        // kitap yokken yalnız resimli kamyon ve düğme
        $this->get('/')->assertOk()->assertSee('Bir kamyon hikâye')->assertSee('kamyon.webp')->assertDontSee('data-kamyon', false);

        $this->book(['title' => 'Taslak kitap', 'is_published' => false]);
        $first = $this->book(['title' => 'Eski <b>kitap</b>']);
        $second = $this->book(['title' => 'Yeni kitap'], ['front_id' => $this->cover()->id]);
        $html = $this->get('/')->assertSee('data-form="form-'.$form->id.'"', false)->assertSee('data-kitap="'.$first->id.'"', false)->assertSee('data-kitap="'.$second->id.'"', false)
            ->assertSee('Eski &lt;b&gt;kitap&lt;/b&gt;: kamyona yükle', false)->assertSee('Yola çık')->assertSee('data-okul="OKUL"', false)->assertDontSee('Taslak kitap')->getContent();
        $this->assertSame(2, substr_count($html, 'class="kkitap"'));
        $this->get('/en')->assertSee('Choose the books to load')->assertSee('data-okul="SCHOOL"', false);

        // panelde seçilen sayı geçerlidir
        $section->update(['data' => ['sayi' => 1]]);
        $this->assertSame(1, substr_count($this->get('/')->getContent(), 'class="kkitap"'));

        // formda kitap sorusu yoksa seçilenler taşınamaz: seçim çıkmaz
        $form->update(['fields' => collect($form->fields)->reject(fn ($f) => $f['type'] === 'kitap')->values()->all()]);
        $this->get('/')->assertSee('kamyon.webp')->assertDontSee('data-kamyon', false);

        // form kapanınca bölüm de kalkar
        $form->update(['is_open' => false]);
        $this->get('/')->assertOk()->assertDontSee('kamyon.webp');
    }

    public function test_reading_corner_follows_the_theme_and_game_chosen_in_the_panel(): void
    {
        $this->withoutScene();
        $book = $this->book(['title' => 'Vakvak "Gölde"'], ['front_id' => $this->cover()->id]);
        PageStore::store($book->editions()->first(), $this->picture());
        $section = $this->section('onizleme', ['baslik' => ['tr' => 'Önce içine bakın', 'en' => null]]);
        $data = function (): array {
            preg_match('~id="okuma-veri">(.*?)</script>~s', $this->get('/')->assertOk()->getContent(), $m);

            return json_decode($m[1], true);
        };

        // Eski kayıtta tema ve oyun yoktur: orman ve oyun açık sayılır
        $this->assertSame(['orman', true, 'Yaşasın, bütün yıldızları buldunuz!'], [$data()['tema'], $data()['oyun'], $data()['metin']['hepsi']]);
        $this->get('/')->assertSeeInOrder(['Önce içine bakın', 'class="kumanda simgeli"', 'class="ac sdugme"', 'Kitabı aç', 'class="kucuk arka"', 'Arkasını çevir', 'class="kucuk ses"', 'class="kucuk buyut"', 'Baştan oku', 'Vakvak &quot;Gölde&quot;: ', 'İpi çek'], false);
        $this->get(lroute('books.show', $book->slug))->assertSee('class="ac dugme"', false)->assertDontSee('simgeli')->assertDontSee('okuma-veri');

        $section->update(['data' => ['tema' => 'deniz', 'oyun' => false]]);
        $this->assertSame(['deniz', false], [$data()['tema'], $data()['oyun']]);
        $section->update(['data' => ['tema' => '../uzay']]);
        $this->assertSame('orman', $data()['tema']);
        foreach (array_keys(Home::THEMES) as $theme) { // panelde seçilen her temanın çizimleri sitede var
            $this->assertSame(1, preg_match("~^  {$theme}: (.*)\$~m", file_get_contents(resource_path('js/okuma.js')), $m), $theme);
            preg_match_all("~\['(\w+)'~", $m[1], $names);
            $this->assertCount(12, $names[1]);
            foreach ($names[1] as $name) {
                $this->assertFileExists(public_path("gorsel/sahne/{$name}.webp"));
            }
        }
    }

    public function test_scene_is_saved_with_posters_and_can_be_restored(): void
    {
        $this->asAdmin();
        $data = Scene::data();
        $data['sayfalar'][0]['baslik']['tr'] = 'Yepyeni başlık';
        $data['sayfalar'][1]['gizli'] = true;
        $upload = fn () => collect($this->posters())->map(fn ($path, $name) => UploadedFile::fake()->createWithContent("{$name}.jpg", file_get_contents($path)))->all();

        $page = Livewire::test(SceneEditor::class)->assertOk();
        foreach ($upload() as $name => $file) {
            $page->set("kareler.{$name}", $file);
        }
        $page->call('store', json_encode($data), null);
        $first = SceneVersion::sole();
        $page->assertReturned(['surum' => $first->id]);
        $this->assertCount(6, Storage::disk('public')->files("sahne/{$first->folder}"));
        $this->get('/')->assertSee('Yepyeni başlık')->assertSee("/sahne/{$first->folder}/genis-kapali.webp", false);
        $this->assertCount(2, $this->scene()['sayfalar']);
        $this->assertStringContainsString('sahnesini güncelledi', ActivityLog::latest('id')->first()->description ?? json_encode(ActivityLog::latest('id')->first()->toArray(), JSON_UNESCAPED_UNICODE));

        // Başka pencerede açık kalan eski düzenleyici üstüne yazamaz
        $page->call('store', json_encode($data), null);
        $this->assertArrayHasKey('hata', $page->effects['returns'][0] ?? []);
        $this->assertSame(1, SceneVersion::count());

        Scene::restoreDefault();
        $this->get('/')->assertDontSee('Yepyeni başlık');
        $page->callAction('restore', arguments: ['id' => $first->id]);
        $this->get('/')->assertSee('Yepyeni başlık');
    }

    public function test_only_the_last_twenty_scenes_and_their_files_are_kept(): void
    {
        $first = Scene::save(Scene::data(), $this->posters());
        foreach (range(1, 20) as $i) {
            Scene::restoreDefault();
        }
        $this->assertSame(20, SceneVersion::count());
        $this->assertSame([], Storage::disk('public')->files("sahne/{$first->folder}"));
    }

    public function test_broken_scenes_are_refused_with_a_reason(): void
    {
        $posters = $this->posters();
        $change = function (callable $edit): array {
            $data = Scene::data();
            $edit($data);

            return $data;
        };
        foreach ([
            'arası sayfa' => fn (&$d) => $d['sayfalar'] = [], 'En az bir sayfa görünür' => function (&$d) {
                foreach ($d['sayfalar'] as &$p) {
                    $p['gizli'] = true;
                }
            },
            'Türkçe başlık' => fn (&$d) => $d['sayfalar'][0]['baslik'] = ['tr' => ' '], 'en fazla 120 harf' => fn (&$d) => $d['sayfalar'][0]['baslik']['tr'] = str_repeat('a', 121),
            'renklerden biri geçersiz' => fn (&$d) => $d['sayfalar'][0]['renk']['ust'] = 'red;}</style>', 'renklerden biri eksik' => fn (&$d) => $d['sayfalar'][0]['renk']['halka'] = ['#FFFFFF'],
            'görsel bulunamadı' => fn (&$d) => $d['sayfalar'][0]['parcalar'][0]['g'] = 'hazir:../../.env', 'en fazla 45 parça' => fn (&$d) => $d['sayfalar'][0]['cevre'] = array_fill(0, 46, $d['sayfalar'][0]['cevre'][0]),
            'adres https://' => fn (&$d) => $d['sayfalar'][0]['dugmeler'][0] = ['yazi' => ['tr' => 'x'], 'hedef' => 'adres', 'adres' => 'javascript:alert(1)'], 'gideceği yeri seçin' => fn (&$d) => $d['sayfalar'][0]['dugmeler'][0]['hedef'] = 'kitap:999',
            'numaraları karışmış' => fn (&$d) => $d['sayfalar'][1]['id'] = 1, 'en fazla 3 düğme' => fn (&$d) => $d['sayfalar'][0]['dugmeler'] = array_fill(0, 4, $d['sayfalar'][0]['dugmeler'][0]),
        ] as $reason => $edit) {
            try {
                Scene::save($change($edit), $posters);
                $this->fail("Kabul edildi: {$reason}");
            } catch (ValidationException $e) {
                $this->assertStringContainsString($reason, $e->validator->errors()->first());
            }
        }
        $this->assertSame(0, SceneVersion::count());

        // Sınır dışı sayılar sınıra çekilir, tanınmayan alanlar atılır
        $clean = Scene::validate($change(function (&$d) {
            $d['sayfalar'][0]['parcalar'][0] = ['g' => 'hazir:gunes', 'x' => 1e9, 'z' => 'abc', 'w' => -5, 'zararli' => '<script>', 'stem' => 1];
            $d['baska'] = 1;
        }));
        $piece = $clean['sayfalar'][0]['parcalar'][0];
        $this->assertEquals(['g' => 'hazir:gunes', 'x' => 20, 'z' => 0, 'w' => .1, 'stem' => true], $piece);
        $this->assertArrayNotHasKey('baska', $clean);
        $this->assertEquals($clean, Scene::validate($clean), 'kaydedilen sahne yeniden kaydedilince değişmez');
    }

    public function test_scene_survives_a_deleted_picture(): void
    {
        $media = $this->cover();
        $data = Scene::data();
        $data['sayfalar'][0]['parcalar'][0]['g'] = "medya:{$media->id}";
        Scene::save($data, $this->posters());
        $count = count($this->scene()['sayfalar'][0]['parcalar']);
        $this->assertContains('Ana sayfa: üst sahne', $media->usages());
        $media->delete();
        $this->assertCount($count - 1, $this->scene()['sayfalar'][0]['parcalar']);
        $this->asAdmin();
        $this->get('/yonetim/sahne')->assertOk();
    }

    public function test_untouched_default_scene_passes_its_own_rules(): void
    {
        $this->assertEquals(array_column(Scene::data()['sayfalar'], 'id'), array_column(Scene::validate(Scene::data())['sayfalar'], 'id'));
        foreach (json_decode(file_get_contents(resource_path('sahne/renkler.json')), true) as $palette) {
            $data = Scene::data();
            $data['sayfalar'][0]['renk'] = $palette['renk'];
            $this->assertSame($palette['renk']['ust'], Scene::validate($data)['sayfalar'][0]['renk']['ust']);
        }
    }
}

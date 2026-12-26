<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Guide;
use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\PanelGuide;
use App\Filament\Support\PanelSearch;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

class PanelGuideTest extends TestCase
{
    use MakesBooks, RefreshDatabase;

    private const MENU = [
        'Kitaplar' => ['Kitaplar', 'Fiyat ve stok', 'Seriler', 'Setler', 'Yazarlar ve çizerler', 'Yaş grupları ve türler', 'Sayfa filigranı'],
        'Sayfalar ve blog' => ['Ana sayfa: üst sahne', 'Ana sayfa: bölümler', 'Blog yazıları', 'Diğer sayfalar', 'Görseller', 'Boyama resimleri'],
        'Mesajlar ve bülten' => ['Gelen mesajlar', 'Yorumlar', 'Bülten'],
        'Raporlar' => ['Ziyaret raporu', 'Satın Al raporu'],
        'Site ayarları' => ['Site ve şirket bilgileri', 'İletişim bilgileri', 'Sosyal medya ve markalar', 'Menüler', 'Renkler ve yazı tipleri', 'Düğme ve başlık yazıları', 'Çeviriler', 'Formlar'],
        'Yönetim' => ['Yöneticiler', 'Çöp kutusu', 'İşlem günlüğü', 'Güvenlik', 'E-posta ayarları', 'Google ayarları', 'Taşınan adresler'],
    ];

    private const SUPER = ['Yöneticiler', 'İşlem günlüğü', 'Güvenlik', 'E-posta ayarları'];

    private function enter(bool $super = false): void
    {
        $user = User::factory();
        $this->actingAs(($super ? $user->super() : $user)->create()->fresh());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    /** @return array<string, list<string>> */
    private function menu(): array
    {
        return collect(Filament::getNavigation())->mapWithKeys(fn ($g) => [(string) $g->getLabel() => collect($g->getItems())->map->getLabel()->values()->all()])->all();
    }

    public function test_menu_is_grouped_by_subject(): void
    {
        $this->enter(super: true);
        $menu = $this->menu();
        $this->assertSame(['Ne yapmak istiyorsunuz?', 'Panel', 'Siteyi aç'], collect($menu[''])->sort()->values()->all());
        $this->assertSame('Ne yapmak istiyorsunuz?', $menu[''][0]);
        unset($menu['']);
        $this->assertSame(self::MENU, $menu);
    }

    public function test_rarely_used_groups_start_closed(): void
    {
        $this->enter(super: true);
        $closed = collect(Filament::getNavigation())->filter(fn ($g) => $g->isCollapsed())->map->getLabel()->values()->all();
        $this->assertSame(['Raporlar', 'Site ayarları', 'Yönetim'], $closed);
    }

    public function test_normal_admin_never_sees_super_admin_work(): void
    {
        $this->enter();
        $this->assertSame(array_values(array_diff(self::MENU['Yönetim'], self::SUPER)), $this->menu()['Yönetim']);
        $places = PanelGuide::tasks()->pluck('yer')->join('|');
        $found = collect(['yönetici', 'günlük', 'smtp', 'kim yaptı'])->flatMap(fn ($q) => PanelGuide::search($q)->pluck('yer'))->join('|');
        foreach (self::SUPER as $name) {
            $this->assertStringNotContainsString("→ {$name}", $places);
            $this->assertStringNotContainsString("→ {$name}", $found);
        }
        Livewire::test(Guide::class)->assertDontSee('Yeni yönetici eklemek')->assertDontSee('Kimin neyi değiştirdiğine');

        $this->flushSession();
        $this->enter(super: true);
        Livewire::test(Guide::class)->assertSee('Yeni yönetici eklemek')->assertSee('Kimin neyi değiştirdiğine');
    }

    public function test_every_screen_in_the_menu_has_an_explanation(): void
    {
        $this->enter(super: true);
        $known = PanelGuide::screens();
        $screens = [...Filament::getResources(), ...array_diff(Filament::getPages(), [Guide::class, Dashboard::class])];
        foreach ($screens as $screen) {
            $this->assertArrayHasKey($screen, $known, "{$screen} için açıklama yok");
        }
        $this->assertCount(count($screens), $known);
        foreach ($known as $screen => [$text]) {
            $html = $this->get($screen::getUrl())->assertOk()->getContent();
            $this->assertStringContainsString($text ? e($text) : 'fi-header-subheading', $html, "{$screen} açıklamasız");
        }
    }

    public function test_every_job_opens_a_screen(): void
    {
        $this->enter(super: true);
        $tasks = PanelGuide::tasks();
        $this->assertGreaterThan(25, $tasks->count());
        foreach ($tasks as $task) {
            $this->get($task['url'])->assertOk();
            $this->assertNotSame('', $task['nasil']);
        }
    }

    public function test_search_finds_the_right_place(): void
    {
        $this->enter(super: true);
        $cases = [
            'telefon' => 'İletişim bilgileri', 'telefonu değiştir' => 'İletişim bilgileri', 'WHATSAPP' => 'İletişim bilgileri', 'logo' => 'Site ve şirket bilgileri', 'fiyat' => 'Fiyat ve stok',
            'fiyatı nasıl değiştiririm' => 'Fiyat ve stok', 'KVKK' => 'Diğer sayfalar', 'hakkımızda' => 'Diğer sayfalar', 'instagram' => 'Sosyal medya ve markalar', 'silinen' => 'Çöp kutusu',
            'yorum onayla' => 'Yorumlar', 'kitap ekle' => 'Kitaplar', 'mersis' => 'Site ve şirket bilgileri', 'filigran' => 'Sayfa filigranı', 'gelen kutusu' => 'Gelen mesajlar',
            'yönlendirme' => 'Taşınan adresler', 'turler' => 'Türler', 'şifre' => 'Profil', 'blog yazısı' => 'Blog yazıları', 'set' => 'Setler', 'ingilizce' => 'Çeviriler', 'renk' => 'Renkler ve yazı tipleri',
        ];
        foreach ($cases as $query => $place) {
            $this->assertStringEndsWith($place, (string) (PanelGuide::search($query)->first()['yer'] ?? ''), "\"{$query}\" yanlış yere götürüyor");
        }
        foreach (['', '   ', 'a', 'zzzqqq', '%%%', '<script>', str_repeat('uzun ', 500)] as $odd) {
            $this->assertCount(0, PanelGuide::search($odd), $odd);
        }
    }

    public function test_top_search_shows_places_first_and_keeps_records(): void
    {
        $this->enter();
        $this->book(['title' => 'Telefonun Sırrı']);
        $results = app(PanelSearch::class)->getResults('telefon')->getCategories();
        $this->assertSame('Panelde nerede?', $results->keys()->first());
        $this->assertLessThanOrEqual(6, count($results->first()));
        $this->assertStringContainsString('Telefonun Sırrı', $results->skip(1)->flatten()->map(fn ($r) => (string) $r->title)->join('|'));
        $this->assertInstanceOf(PanelSearch::class, Filament::getGlobalSearchProvider());
    }

    public function test_guide_page_filters_while_typing(): void
    {
        $this->enter();
        Livewire::test(Guide::class)->assertSee('Yeni kitap eklemek')->assertSee('Mesajlar ve bülten')
            ->set('q', 'telefon')->assertSee('Telefonu, WhatsApp')->assertDontSee('Yeni kitap eklemek')
            ->set('q', 'zzzqqq')->assertSee('Buna uyan bir iş bulunamadı')
            ->set('q', '<img src=x onerror=alert(1)>')->assertDontSee('<img src=x', false)
            ->set('q', '')->assertSee('Yeni kitap eklemek');
    }

    public function test_ages_and_genres_share_one_menu_item(): void
    {
        $this->enter();
        foreach ([AgeGroupResource::class, GenreResource::class] as $resource) {
            $this->get($resource::getUrl())->assertOk()->assertSee(AgeGroupResource::getUrl())->assertSee(GenreResource::getUrl())->assertSee('Türler');
        }
        $this->assertFalse(GenreResource::shouldRegisterNavigation());
        $this->assertStringContainsString('turler', implode(' ', AgeGroupResource::getNavigationItemActiveRoutePattern()));
    }

    public function test_newsletters_and_members_share_one_menu_item(): void
    {
        $this->enter();
        foreach ([NewsletterResource::class, SubscriberResource::class] as $resource) {
            $this->get($resource::getUrl())->assertOk()->assertSee(NewsletterResource::getUrl())->assertSee(SubscriberResource::getUrl())->assertSee('Üyeler');
        }
        $this->assertStringContainsString('bulten-uyeleri', implode(' ', NewsletterResource::getNavigationItemActiveRoutePattern()));
        $this->assertStringEndsWith('Bülten → Üyeler', PanelGuide::search('bülten üyeleri')->first()['yer']);
        $this->assertStringEndsWith('→ Bülten', PanelGuide::search('bülten gönder')->first()['yer']);
    }

    public function test_edit_screens_have_no_list_explanation(): void
    {
        $this->enter();
        $this->get(BookResource::getUrl('create'))->assertOk()->assertDontSee('dc-aciklama', false);
    }
}

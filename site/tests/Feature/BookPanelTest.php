<?php

namespace Tests\Feature;

use App\Enums\Binding;
use App\Enums\Stock;
use App\Filament\Pages\Prices;
use App\Filament\Resources\AgeGroups\AgeGroupResource;
use App\Filament\Resources\AgeGroups\Pages\ManageAgeGroups;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Books\Pages\CreateBook;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Filament\Resources\BookSets\Pages\CreateBookSet;
use App\Filament\Resources\People\Pages\ManagePeople;
use App\Filament\Resources\Series\Pages\ManageSeries;
use App\Models\ActivityLog;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Edition;
use App\Models\Person;
use App\Models\Series;
use App\Support\PageCache;
use App\Support\PriceChange;
use App\Support\Trash;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

class BookPanelTest extends TestCase
{
    use MakesBooks;

    public function test_every_screen_opens_and_visitors_are_sent_to_login(): void
    {
        $book = $this->book();
        $set = BookSet::create(['name' => 'Set']);
        Series::create(['name' => 'Seri']);
        AgeGroup::create(['name' => ['tr' => '3-5 yaş', 'en' => null]]);
        $urls = ['', '/kitaplar', '/kitaplar/ekle', "/kitaplar/{$book->id}/duzenle", "/kitaplar/{$book->id}/kapak-ve-sayfalar", '/fiyatlar', '/seriler', '/setler', '/setler/ekle', "/setler/{$set->id}/duzenle", '/kisiler', '/yas-gruplari', '/turler', '/satin-al-raporu', '/onizleme', '/cop-kutusu'];

        foreach ($urls as $url) {
            $this->get("/yonetim{$url}")->assertRedirect('/yonetim/login');
        }
        $this->asAdmin();
        foreach ($urls as $url) {
            $this->get("/yonetim{$url}")->assertOk();
        }
    }

    public function test_a_book_typed_in_the_panel_appears_on_the_site(): void
    {
        $this->asAdmin();
        $undo = Repeater::fake();
        $author = Person::create(['name' => 'Zeynep Yazar']);
        $second = Person::create(['name' => 'Ali Yazar']);
        $age = AgeGroup::create(['name' => ['tr' => '3-5 yaş', 'en' => 'Ages 3-5']]);
        $cover = $this->cover();

        Livewire::test(CreateBook::class)->fillForm([
            'title' => 'Yepyeni Kitap', 'description' => ['tr' => 'Güzel bir hikâye.', 'en' => null], 'is_published' => true,
            'authors' => [$author->id, $second->id], 'ageGroups' => [$age->id],
            'editions' => [
                ['language' => 'tr', 'stock' => 'in_stock', 'price' => '179.90', 'list_price' => '240', 'shop_url' => self::SHOP, 'isbn' => '978-605-311-000-2', 'front_id' => $cover->id, 'page_count' => 48, 'binding' => 'hardcover', 'is_published' => true, 'preview_enabled' => true],
                ['language' => 'en', 'title' => 'Brand New Book', 'stock' => 'sold_out', 'is_published' => true, 'preview_enabled' => true],
            ],
        ])->call('create')->assertHasNoFormErrors()->assertRedirect();

        $book = Book::sole();
        $this->assertSame('yepyeni-kitap', $book->slug);
        $this->assertSame(['Zeynep Yazar', 'Ali Yazar'], $book->authors->pluck('name')->all());
        $this->assertSame([Binding::Hardcover, null], $book->editions->pluck('binding')->all());
        $this->assertSame(['Sistem' => false], ['Sistem' => ActivityLog::where('user_name', 'Sistem')->where('sentence', 'like', '%Yepyeni%')->exists()]);
        $this->get('/kitaplar')->assertSee('Yepyeni Kitap')->assertSee('179,90 TL')->assertSee('240 TL');
        $this->get('/kitaplar/yepyeni-kitap')->assertSee('Zeynep Yazar')->assertSee('3-5 yaş')->assertSee('Sert kapak')->assertSee($cover->url(480))->assertSee('Brand New Book');
        $undo();
    }

    public function test_wrong_entries_are_explained(): void
    {
        $this->asAdmin();
        $undo = Repeater::fake();
        $this->book([], ['isbn' => '9786053110002']);
        $edition = ['language' => 'tr', 'stock' => 'in_stock'];

        foreach ([
            [['title' => null], ['title']],
            [['title' => str_repeat('a', 251)], ['title']],
            [['title' => 'A', 'editions' => []], ['editions']],
            [['title' => 'A', 'editions' => [['price' => '100', 'list_price' => '90'] + $edition]], ['editions.0.list_price']],
            [['title' => 'A', 'editions' => [['price' => '-5'] + $edition]], ['editions.0.price']],
            [['title' => 'A', 'editions' => [['shop_url' => 'https://baska-site.com/urun'] + $edition]], ['editions.0.shop_url']],
            [['title' => 'A', 'editions' => [['isbn' => '9786053110001'] + $edition]], ['editions.0.isbn']],
            [['title' => 'A', 'editions' => [['isbn' => '978-605-311-000-2'] + $edition]], ['editions.0.isbn']],
            [['title' => 'A', 'color' => 'kırmızı'], ['color']],
        ] as [$data, $errors]) {
            Livewire::test(CreateBook::class)->fillForm($data + ['editions' => [$edition]])->call('create')->assertHasFormErrors($errors);
        }
        $this->assertSame(1, Book::count());
        $undo();
    }

    public function test_editing_links_is_logged_and_refreshes_the_site(): void
    {
        $this->asAdmin();
        [$a, $b, $c] = collect(['Ayşe', 'Banu', 'Can'])->map(fn ($name) => Person::create(['name' => $name]))->all();
        $book = $this->book(['title' => 'Bağlı Kitap']);
        $book->authors()->attach([$a->id, $b->id]);
        $book->illustrators()->attach($c);
        PageCache::flush();
        $version = PageCache::version();

        Livewire::test(EditBook::class, ['record' => $book->id])->assertFormSet(['authors' => [$a->id, $b->id]])->fillForm(['authors' => [$b->id, $a->id]])->call('save')->assertHasNoFormErrors();

        $book = $book->fresh();
        $this->assertSame(['Banu', 'Ayşe'], $book->authors->pluck('name')->all());
        $this->assertSame(['Can'], $book->illustrators->pluck('name')->all(), 'çizer bağı bozulmaz');
        $this->assertNotSame($version, PageCache::version());
        $log = ActivityLog::where('event', 'updated')->latest('id')->first();
        $this->assertSame([['alan' => 'Yazar', 'eski' => 'Ayşe, Banu', 'yeni' => 'Banu, Ayşe']], $log->changes);

        // Silinen kişi kitaptan kalkar, geri yüklenince yerine döner
        $a->delete();
        $this->assertSame(['Banu'], $book->fresh()->authors->pluck('name')->all());
        Livewire::test(EditBook::class, ['record' => $book->id])->fillForm(['authors' => [$b->id, $c->id]])->call('save');
        $a->restore();
        $this->assertEqualsCanonicalizing(['Banu', 'Can', 'Ayşe'], $book->fresh()->authors->pluck('name')->all());
    }

    public function test_removed_edition_goes_to_trash_and_book_returns_whole(): void
    {
        $this->asSuper();
        $book = $this->book(['title' => 'İki Dilli']);
        $english = $this->edition($book, ['language' => 'en', 'sort' => 2]);
        $first = $book->editions()->first();

        $page = Livewire::test(EditBook::class, ['record' => $book->id]);
        $items = $page->get('data.editions');
        unset($items["record-{$english->id}"]);
        $page->set('data.editions', $items)->call('save')->assertHasNoFormErrors();
        $this->assertSoftDeleted($english);
        $this->assertContains("baski-{$english->id}", Trash::items(auth()->user())->keys());

        $english->refresh()->restore();
        $book->delete();
        $this->get("/kitaplar/{$book->slug}")->assertNotFound();
        $this->get("/git/baski/{$first->id}")->assertNotFound();
        $book->restore();
        $this->assertSame(2, $book->fresh()->editions()->count());

        $book->delete();
        $book->forceDelete();
        $this->assertSame(0, Edition::withTrashed()->count());
    }

    public function test_list_filters_and_switches(): void
    {
        $this->asAdmin();
        $ready = $this->book(['title' => 'Tamam Kitap'], ['front_id' => $this->cover()->id]);
        $half = $this->book(['title' => 'Eksik Kitap'], ['price' => null]);
        $sold = $this->book(['title' => 'Tükenmiş'], ['stock' => Stock::SoldOut, 'shop_url' => null, 'front_id' => $this->cover([200, 60, 20])->id]);

        Livewire::test(ListBooks::class)->assertCanSeeTableRecords([$ready, $half, $sold])
            ->filterTable('missing')->assertCanSeeTableRecords([$half])->assertCanNotSeeTableRecords([$ready, $sold])->removeTableFilters()
            ->filterTable('stock', 'sold_out')->assertCanSeeTableRecords([$sold])->assertCanNotSeeTableRecords([$ready])->removeTableFilters()
            ->searchTable('eksik')->assertCanSeeTableRecords([$half])->assertCanNotSeeTableRecords([$ready])->searchTable()
            ->call('updateTableColumnState', 'is_published', (string) $ready->id, false)
            ->callTableAction('delete', $half);
        $this->assertFalse($ready->fresh()->is_published);
        $this->assertSoftDeleted($half);
        $this->assertSame(['ön kapak', 'fiyat'], $half->editions()->first()->missing());
        $this->assertStringContainsString('signature=', $ready->fresh()->draftUrl());
    }

    public function test_prices_are_changed_inline_and_in_bulk(): void
    {
        $this->asAdmin();
        $a = $this->book(['title' => 'A'], ['price' => 100])->editions()->first();
        $b = $this->book(['title' => 'B'], ['price' => null])->editions()->first();
        $c = $this->book(['title' => 'C'], ['price' => 59.90, 'list_price' => 80])->editions()->first();

        $page = Livewire::test(Prices::class)->call('updateTableColumnState', 'price', (string) $a->id, '149.90');
        $this->assertSame('149.90', $a->fresh()->price);
        $this->assertDatabaseHas('activity_logs', ['event' => 'updated', 'user_name' => 'Yönetici Ali']);
        foreach (['-1', 'abc', '1000000'] as $bad) {
            $page->call('updateTableColumnState', 'price', (string) $a->id, $bad);
        }
        $this->assertSame('149.90', $a->fresh()->price);
        $page->call('updateTableColumnState', 'list_price', (string) $a->id, '');
        $this->assertNull($a->fresh()->list_price);

        $page->selectTableRecords([$a->id, $b->id, $c->id])->callAction(TestAction::make('reprice')->table()->bulk(), ['percent' => -10, 'rounding' => '1', 'old' => 'set'])->assertHasNoFormErrors();
        $this->assertSame(['135.00', '149.90'], [$a->fresh()->price, $a->fresh()->list_price]);
        $this->assertSame(['54.00', '59.90'], [$c->fresh()->price, $c->fresh()->list_price]);
        $this->assertNull($b->fresh()->price);
        $page->selectTableRecords([$a->id])->callAction(TestAction::make('reprice')->table()->bulk(), ['percent' => -95, 'rounding' => '1', 'old' => 'keep'])->assertHasFormErrors(['percent']);

        Edition::whereKey($a->id)->toBase()->update(['price_updated_at' => now()->subDays(91)]);
        Livewire::test(Prices::class)->filterTable('stale')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b, $c]);
    }

    public function test_rounding(): void
    {
        foreach ([['0.01', 18333, 18333], ['1', 18349, 18300], ['1', 18350, 18400], ['5', 18333, 18500], ['10', 18333, 18000], ['.90', 18333, 18290], ['10', 120, 100]] as [$mode, $in, $out]) {
            $this->assertSame($out, PriceChange::round($in, $mode), "{$mode} {$in}");
        }
    }

    public function test_short_lists_add_sort_and_delete(): void
    {
        $this->asAdmin();
        Livewire::test(ManageAgeGroups::class)->callAction('create', ['name' => ['tr' => '0-3 yaş', 'en' => 'Ages 0-3']])->assertHasNoFormErrors()
            ->callAction('create', ['name' => ['tr' => '3-5 yaş', 'en' => null]])->callAction('create', ['name' => ['tr' => null]])->assertHasFormErrors(['name.tr']);
        [$first, $second] = AgeGroup::all()->all();
        $book = $this->book();
        $book->ageGroups()->attach([$first->id, $second->id]);

        $version = PageCache::version();
        Livewire::test(ManageAgeGroups::class)->call('reorderTable', [(string) $second->id, (string) $first->id]);
        $this->assertSame([$second->id, $first->id], AgeGroup::pluck('id')->all());
        $this->assertNotSame($version, PageCache::version(), 'sıralama sitedeki sayfaları yeniler');

        Livewire::test(ManageAgeGroups::class)->callTableAction('delete', $first);
        $this->get("/kitaplar/{$book->slug}")->assertOk()->assertSee('3-5 yaş')->assertDontSee('0-3 yaş');

        Livewire::test(ManagePeople::class)->callAction('create', ['name' => 'Ece Yazar'])->assertHasNoFormErrors()->callAction('create', ['name' => 'Ece Yazar'])->assertHasFormErrors(['name']);
        Livewire::test(ManageSeries::class)->callAction('create', ['name' => 'Yeni Seri', 'is_published' => true])->assertHasNoFormErrors();
        $this->assertSame('yeni-seri', Series::sole()->slug);
    }

    public function test_set_keeps_the_chosen_order(): void
    {
        $this->asAdmin();
        [$a, $b] = [$this->book(['title' => 'Alfa']), $this->book(['title' => 'Beta'])];

        Livewire::test(CreateBookSet::class)->fillForm(['name' => 'İkili Set', 'books' => [$b->id, $a->id], 'stock' => 'in_stock', 'price' => 180, 'shop_url' => self::SHOP, 'is_published' => true])->call('create')->assertHasNoFormErrors();
        $this->assertSame(['Beta', 'Alfa'], BookSet::sole()->books->pluck('title')->all());
        $this->get('/setler/ikili-set')->assertSeeInOrder(['Beta', 'Alfa'])->assertSee('180 TL');
        Livewire::test(CreateBookSet::class)->fillForm(['name' => 'Boş Set', 'books' => []])->call('create')->assertHasFormErrors(['books']);
    }

    public function test_only_super_admin_deletes_for_good(): void
    {
        $book = $this->book();
        $book->delete();
        $this->assertFalse($this->asAdmin()->can('forceDelete', $book));
        $this->assertTrue($this->asSuper()->can('forceDelete', $book));
        $this->assertNotEmpty(Filament::getPanel('admin')->getResources());
        $this->assertStringContainsString('/yonetim/kitaplar', BookResource::getUrl());
        $this->assertStringContainsString('/yonetim/yas-gruplari', AgeGroupResource::getUrl());
    }
}

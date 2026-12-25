<?php

namespace Tests\Feature;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\Person;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Activity;
use App\Support\ActivityReader;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use MakesBooks, MakesContent;

    private function last(string $event): ActivityLog
    {
        return ActivityLog::where('event', $event)->latest('id')->firstOrFail();
    }

    public function test_entered_values_are_kept_when_a_record_is_added(): void
    {
        $this->asAdmin();
        Person::create(['name' => 'Örnek Yazar', 'bio' => ['tr' => 'Ankara’da doğdu.', 'en' => null]]);

        $changes = collect($this->last('created')->changes)->pluck('yeni', 'alan');
        $this->assertSame('Örnek Yazar', $changes['Ad soyad']);
        $this->assertContains('Ankara’da doğdu.', $changes->all());
        $this->assertNotContains('boş', $changes->all(), 'boş bırakılan alan yazılmaz');
    }

    public function test_change_at_the_end_of_a_long_text_is_visible(): void
    {
        $this->asAdmin();
        $long = '<p>'.str_repeat('Uzun bir tanıtım yazısı. ', 60).'</p>';
        $book = $this->book(['description' => ['tr' => $long, 'en' => null]]);
        $book->update(['description' => ['tr' => $long.'<p>Bambaşka bir son.</p>', 'en' => null]]);

        $change = $this->last('updated')->changes[0];
        $this->assertStringContainsString('Bambaşka bir son.', $change['yeni']);
        $this->assertStringNotContainsString('Bambaşka', $change['eski']);
        $this->assertStringNotContainsString('<p>', $change['yeni']);
        $this->assertLessThan(230, mb_strlen($change['yeni']));

        $post = $this->blogPost();
        $post->update(['body' => [$this->text('<p>İkinci cümle burada.</p>')]]);
        $change = $this->last('updated')->changes[0];
        $this->assertSame(['İlk cümle burada.', 'İkinci cümle burada.'], [$change['eski'], $change['yeni']]);
    }

    public function test_opening_hours_are_written_in_words(): void
    {
        $this->asSuper();
        Settings::save(['contact.week' => [1 => ['acik' => true, 'ac' => '09:00', 'kapa' => '18:00'], 2 => ['acik' => false, 'ac' => null, 'kapa' => null]]], 'iletişim bilgilerini');

        $text = json_encode($this->last('updated')->changes, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Pazartesi 09:00–18:00', $text);
        $this->assertStringNotContainsString('acik', $text);
    }

    public function test_visitor_content_is_not_copied_into_the_log(): void
    {
        (new Subscriber)->forceFill(['email' => 'okur@ornek.com', 'locale' => 'tr'])->save();

        $log = ActivityLog::where('subject_type', 'subscriber')->firstOrFail();
        $this->assertSame('Ziyaretçi', $log->user_name);
        $this->assertEmpty($log->changes);
        $this->assertStringNotContainsString('okur@ornek.com', ActivityLog::all()->toJson());
    }

    public function test_list_and_detail_show_old_and_new(): void
    {
        $super = $this->asSuper();
        $book = $this->book([], ['price' => 216]);
        $book->editions->first()->update(['price' => 245]);
        $log = $this->last('updated');

        $this->get('/yonetim/islem-gunlugu')->assertOk()->assertSee('Son 30 günde kim ne yaptı?')->assertSeeInOrder(['216 TL', '245 TL'])->assertSee($super->name)->assertSee('Bugün');
        $this->assertStringContainsString("/kitaplar/{$book->id}/", ActivityReader::url($log));
        Livewire::test(ListActivityLogs::class)->mountAction(TestAction::make('ayrinti')->table($log))
            ->assertMountedActionModalSee(['Neyi değiştirdi?', 'Önce', 'Sonra', 'Kaydı panelde aç']);
    }

    public function test_typed_code_is_shown_as_plain_text(): void
    {
        $this->asSuper();
        Person::create(['name' => 'Ali <script>alert(1)</script>']);
        $log = $this->last('created');

        $this->get('/yonetim/islem-gunlugu')->assertOk()->assertDontSee('<script>alert(1)', false);
        $html = view('filament.gunluk-ayrinti', ['log' => $log, 'url' => null])->render();
        $this->assertStringNotContainsString('<script>', $html);
        [$old, $new] = ActivityReader::marked('bir <b>iki</b> üç', 'bir <i>dört</i> üç');
        $this->assertSame('bir <mark>&lt;b&gt;iki&lt;/b&gt;</mark> üç', (string) $old);
        $this->assertSame('bir <mark>&lt;i&gt;dört&lt;/i&gt;</mark> üç', (string) $new);
    }

    public function test_filters_tabs_and_search(): void
    {
        $super = $this->asSuper();
        $this->blogPost();
        $post = $this->last('created');
        $other = User::factory()->create(['name' => 'Veli']);
        $this->actingAs($other);
        $book = $this->book([], ['price' => 199]);
        $made = ActivityLog::where('subject_type', 'book')->firstOrFail();
        $this->travelTo(now()->subDays(40), fn () => Activity::write('login', 'panele giriş yaptı', by: $other));
        $login = $this->last('login');
        $this->actingAs($super);

        $list = fn () => Livewire::test(ListActivityLogs::class);
        $list()->filterTable('kim', $other->id)->assertCanSeeTableRecords([$made, $login])->assertCanNotSeeTableRecords([$post]);
        $list()->call('choosePerson', (string) $super->id)->assertCanSeeTableRecords([$post])->assertCanNotSeeTableRecords([$made])
            ->call('choosePerson', (string) $super->id)->assertCanSeeTableRecords([$post, $made]);
        $list()->filterTable('bolum', 'blog')->assertCanSeeTableRecords([$post])->assertCanNotSeeTableRecords([$made, $login]);
        $list()->filterTable('bolum', 'yonetici')->assertCanSeeTableRecords([$login])->assertCanNotSeeTableRecords([$post, $made]);
        $list()->filterTable('tarih', ['donem' => '30'])->assertCanSeeTableRecords([$made])->assertCanNotSeeTableRecords([$login]);
        $list()->filterTable('tarih', ['donem' => 'aralik', 'until' => now()->subDays(35)->toDateString()])->assertCanSeeTableRecords([$login])->assertCanNotSeeTableRecords([$made]);
        $list()->set('activeTab', 'giris')->assertCanSeeTableRecords([$login])->assertCanNotSeeTableRecords([$post, $made]);
        $list()->searchTable($book->title)->assertCanSeeTableRecords([$made])->assertCanNotSeeTableRecords([$post]);
        $list()->searchTable('%')->assertCanNotSeeTableRecords([$post, $made]);
    }

    public function test_bulk_delete_leaves_a_trace_that_cannot_be_deleted(): void
    {
        $super = $this->asSuper();
        $people = collect(['A', 'B', 'C'])->map(fn ($n) => Person::create(['name' => $n]));
        $logs = ActivityLog::where('subject_type', 'person')->orderBy('id')->get();
        Livewire::test(ListActivityLogs::class)->selectTableRecords($logs->take(2)->pluck('id')->all())->callAction(TestAction::make('sil')->table()->bulk(), ['own_password' => 'Deneme12345'])->assertNotified('2 kayıt silindi');

        $this->assertModelMissing($logs[0]);
        $this->assertModelMissing($logs[1]);
        $this->assertModelExists($logs[2]);
        $this->assertModelExists($people[0]);
        $trace = $this->last(ActivityLog::CLEARED);
        $this->assertSame($super->id, $trace->user_id);
        $this->assertStringContainsString('2 kaydı kalıcı olarak sildi', $trace->sentence);

        $this->assertSame(0, ActivityLog::clear([$trace->id]));
        $this->assertModelExists($trace);
        $this->assertSame(1, ActivityLog::where('event', ActivityLog::CLEARED)->count(), 'bir şey silinmediyse iz de yazılmaz');
    }

    public function test_old_records_are_cleaned_by_age(): void
    {
        $this->asSuper();
        $this->travelTo(now()->subDays(200), fn () => Person::create(['name' => 'Eski']));
        Person::create(['name' => 'Yeni']);
        [$old, $new] = ActivityLog::where('subject_type', 'person')->orderBy('id')->get()->all();

        Livewire::test(ListActivityLogs::class)->callAction('temizle', ['yas' => '365', 'own_password' => 'Deneme12345'])->assertNotified('Silinecek kayıt yok');
        $this->assertModelExists($old);
        Livewire::test(ListActivityLogs::class)->callAction('temizle', ['yas' => 'uydurma'])->assertHasActionErrors(['yas']);
        Livewire::test(ListActivityLogs::class)->callAction('temizle', ['yas' => '180', 'own_password' => 'Deneme12345'])->assertNotified('1 kayıt silindi');
        $this->assertModelMissing($old);
        $this->assertModelExists($new);
        Livewire::test(ListActivityLogs::class)->callAction('temizle', ['yas' => 'hepsi', 'own_password' => 'Deneme12345']);
        $this->assertSame([ActivityLog::CLEARED], ActivityLog::distinct()->pluck('event')->all());
    }

    public function test_only_super_admin_can_see_or_delete(): void
    {
        $admin = $this->asAdmin();
        $this->get('/yonetim/islem-gunlugu')->assertForbidden();
        Livewire::test(ListActivityLogs::class)->assertForbidden();
        $this->assertFalse($admin->can('deleteAny', ActivityLog::class));
        $this->assertTrue($this->asSuper()->can('deleteAny', ActivityLog::class));
    }
}

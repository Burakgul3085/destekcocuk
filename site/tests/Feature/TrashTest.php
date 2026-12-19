<?php

namespace Tests\Feature;

use App\Filament\Pages\TrashPage;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\User;
use App\Support\Trash;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrashTest extends TestCase
{
    public function test_restore_brings_the_record_back(): void
    {
        $this->asAdmin();
        ($media = Media::factory()->create(['name' => 'Kapak']))->delete();

        $this->get('/yonetim/cop-kutusu')->assertOk()->assertSee('Kapak')->assertSee('30 gün');
        Livewire::test(TrashPage::class)->callAction(TestAction::make('restore')->table("gorsel-{$media->id}"))->assertNotified('Geri yüklendi');

        $this->assertNotSoftDeleted($media);
        $this->assertSame(['created', 'deleted', 'restored'], ActivityLog::where('subject_type', 'media')->orderBy('id')->pluck('event')->all());
    }

    public function test_only_super_admin_deletes_forever(): void
    {
        ($media = Media::factory()->create())->delete();
        $key = TestAction::make('purge')->table("gorsel-{$media->id}");

        $this->asAdmin();
        Livewire::test(TrashPage::class)->assertActionHidden($key)->assertActionHidden(TestAction::make('empty')->table());

        $this->asSuper();
        Storage::disk('public')->put("medya/{$media->folder}/asil.webp", 'x');
        Livewire::test(TrashPage::class)->callAction($key);
        $this->assertModelMissing($media);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_does_not_see_deleted_admins(): void
    {
        User::factory()->create(['name' => 'Silinen Kişi'])->delete();
        $this->assertCount(0, Trash::items($this->asAdmin()));
        $this->assertNull(Trash::find('yonetici-'.User::onlyTrashed()->first()->id, auth()->user()));
        $this->assertCount(1, Trash::items($this->asSuper()));
    }

    public function test_empty_trash(): void
    {
        $this->asSuper();
        Media::factory(3)->create()->each->delete();
        $keep = Media::factory()->create();
        Livewire::test(TrashPage::class)->callAction(TestAction::make('empty')->table());
        $this->assertSame([$keep->id], Media::withTrashed()->pluck('id')->all());
    }

    public function test_old_items_are_removed_after_thirty_days(): void
    {
        ($old = Media::factory()->create())->delete();
        $this->travel(29)->days();
        ($new = Media::factory()->create())->delete();
        $this->artisan('cop:temizle')->assertSuccessful();
        $this->assertSame(2, Media::onlyTrashed()->count());

        $this->travel(2)->days();
        $this->artisan('cop:temizle')->assertSuccessful();
        $this->assertSame([$new->id], Media::onlyTrashed()->pluck('id')->all());
        $this->assertDatabaseHas('activity_logs', ['event' => 'purged', 'user_name' => 'Sistem']);
    }
}

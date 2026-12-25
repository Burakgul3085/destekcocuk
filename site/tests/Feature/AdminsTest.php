<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class AdminsTest extends TestCase
{
    public function test_panel_pages_by_role(): void
    {
        $open = ['', '/gorseller', '/site-bilgileri', '/tema', '/site-yazilari', '/cop-kutusu', '/profile'];
        $superOnly = ['/yoneticiler', '/islem-gunlugu'];

        $this->asAdmin();
        foreach ($open as $path) {
            $this->get('/yonetim'.$path)->assertOk();
        }
        foreach ($superOnly as $path) {
            $this->get('/yonetim'.$path)->assertForbidden();
        }

        $this->flushSession();
        $this->asSuper();
        foreach ([...$open, ...$superOnly] as $path) {
            $this->get('/yonetim'.$path)->assertOk();
        }
    }

    public function test_super_admin_creates_an_admin(): void
    {
        $this->asSuper();
        Livewire::test(ManageUsers::class)->callAction('create', ['name' => 'Yeni Kişi', 'email' => 'YENI@ornek.com', 'role' => Role::Admin->value, 'is_active' => true, 'password' => 'Lamba-Kayik-77', 'own_password' => 'Deneme12345'])->assertHasNoFormErrors();

        $user = User::where('email', 'yeni@ornek.com')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['sentence' => 'Süper Ayşe, “Yeni Kişi” adlı yöneticiyi ekledi.']);
        $this->assertStringNotContainsString('Lamba-Kayik-77', ActivityLog::all()->toJson());
    }

    public function test_edit_changes_role_and_writes_readable_changes(): void
    {
        $this->asSuper();
        $user = User::factory()->create(['name' => 'Veli']);
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($user), ['name' => 'Veli Can', 'role' => Role::SuperAdmin->value, 'own_password' => 'Deneme12345'])->assertHasNoFormErrors();

        $this->assertTrue($user->refresh()->isSuperAdmin());
        $this->assertEquals([['alan' => 'Ad', 'eski' => 'Veli', 'yeni' => 'Veli Can'], ['alan' => 'Yetki', 'eski' => 'Yönetici', 'yeni' => 'Süper yönetici']], ActivityLog::where('event', 'updated')->latest('id')->first()->changes);
    }

    public function test_last_super_admin_cannot_disappear(): void
    {
        $super = $this->asSuper();
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($super), ['role' => Role::Admin->value, 'own_password' => 'Deneme12345']);
        $this->assertTrue($super->refresh()->isSuperAdmin());

        foreach ([fn () => $super->forceFill(['is_active' => false])->save(), fn () => $super->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('Son süper yönetici korunmadı');
            } catch (ValidationException) {
                $this->assertTrue(User::whereKey($super->getKey())->where('is_active', true)->exists());
                $super = $super->fresh();
            }
        }
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        new User(['name' => 'X', 'email' => 'x@x.com', 'password' => 'abc', 'role' => 'super_admin']);
    }

    public function test_activity_log_is_read_only(): void
    {
        $this->asSuper();
        User::factory()->create();
        $log = ActivityLog::first();

        foreach ([fn () => $log->update(['sentence' => 'x']), fn () => $log->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('Günlük değiştirilebildi');
            } catch (LogicException) {
                $this->assertModelExists($log);
            }
        }
    }
}

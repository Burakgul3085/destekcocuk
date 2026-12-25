<?php

namespace Tests\Feature;

use App\Filament\Auth\EditProfile;
use App\Filament\Auth\Login;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private function attempt(string $email, string $password)
    {
        return Livewire::test(Login::class)->fillForm(['email' => $email, 'password' => $password])->call('authenticate');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/yonetim')->assertRedirect('/yonetim/login');
        $this->get('/yonetim/login')->assertOk();
    }

    public function test_login_works_and_is_logged(): void
    {
        $user = User::factory()->create(['email' => 'ali@ornek.com', 'name' => 'Ali']);
        $this->attempt('ali@ornek.com', 'Deneme12345')->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'login', 'sentence' => 'Ali, panele giriş yaptı.']);
    }

    public function test_inactive_and_trashed_admins_cannot_login(): void
    {
        User::factory()->create(['email' => 'pasif@ornek.com', 'is_active' => false]);
        User::factory()->create(['email' => 'silik@ornek.com'])->delete();

        $this->attempt('pasif@ornek.com', 'Deneme12345')->assertHasFormErrors(['email']);
        $this->attempt('silik@ornek.com', 'Deneme12345')->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_open_session_ends_when_account_is_closed(): void
    {
        $user = $this->asAdmin();
        $this->get('/yonetim')->assertOk();
        $user->forceFill(['is_active' => false])->save();
        $this->get('/yonetim')->assertForbidden();
    }

    public function test_account_locks_after_many_wrong_passwords_even_from_different_addresses(): void
    {
        User::factory()->create(['email' => 'ali@ornek.com']);
        for ($i = 1; $i <= 20; $i++) {
            $this->app['request']->server->set('REMOTE_ADDR', "10.0.0.{$i}");
            event(new Failed('web', User::first(), ['email' => 'ALI@ornek.com', 'password' => 'x']));
        }

        $this->attempt('ali@ornek.com', 'Deneme12345')->assertHasErrors(['data.email']);
        $this->assertGuest();
    }

    public function test_wrong_password_is_logged_without_the_password(): void
    {
        User::factory()->create(['email' => 'ali@ornek.com', 'name' => 'Ali']);
        $this->attempt('ali@ornek.com', 'GizliYanlis99');
        $this->attempt('SifremiBurayaYazdim1@x.com', 'abc');

        $all = ActivityLog::all()->toJson(JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('“Ali” hesabına başarısız', $all);
        $this->assertStringNotContainsString('GizliYanlis99', $all);
        $this->assertStringNotContainsStringIgnoringCase('SifremiBuraya', $all);
    }

    public function test_temporary_password_must_be_changed_first(): void
    {
        $user = $this->asAdmin();
        $user->forceFill(['must_change_password' => true])->save();
        $this->get('/yonetim/gorseller')->assertRedirect('/yonetim/profile');
        $this->get('/yonetim/profile')->assertOk()->assertSee('yeni bir şifre belirleyin');

        Livewire::test(EditProfile::class)->fillForm(['password' => 'Lamba-Kayik-77', 'passwordConfirmation' => 'Lamba-Kayik-77', 'currentPassword' => 'Deneme12345'])->call('save')->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('Lamba-Kayik-77', $user->refresh()->password));
        $this->assertFalse($user->must_change_password);
    }

    public function test_weak_password_is_refused(): void
    {
        $this->asAdmin();
        Livewire::test(EditProfile::class)->fillForm(['password' => 'kisa', 'passwordConfirmation' => 'kisa', 'currentPassword' => 'Deneme12345'])->call('save')->assertHasFormErrors(['password']);
    }
}

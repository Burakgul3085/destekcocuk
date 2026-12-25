<?php

namespace Tests\Feature;

use App\Filament\Auth\RequestPasswordReset;
use App\Mail\SiteMail;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private const NEW = 'Lamba-Kayik-Cetvel-7';

    private function ask(string $email): void
    {
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $email])->call('request')->assertNotified('İsteğiniz alındı');
    }

    public function test_link_arrives_and_works_once(): void
    {
        Mail::fake();
        $this->get('/yonetim/login')->assertOk()->assertSee('password-reset/request');
        $this->get('/yonetim/password-reset/request')->assertOk();
        $user = User::factory()->create(['must_change_password' => true]);
        $this->ask($user->email);

        $link = null;
        Mail::assertSent(SiteMail::class, function (SiteMail $m) use ($user, &$link) {
            preg_match('~href="([^"]+password-reset/reset[^"]+)"~', $m->render(), $found);
            $link = html_entity_decode($found[1] ?? '');

            return $m->hasTo($user->email);
        });
        $this->get($link)->assertOk();
        parse_str(parse_url($link, PHP_URL_QUERY), $q);
        $set = fn () => Livewire::test(ResetPassword::class, ['email' => $q['email'], 'token' => $q['token']])->fillForm(['password' => self::NEW, 'passwordConfirmation' => self::NEW])->call('resetPassword');
        $set()->assertHasNoFormErrors();
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(ActivityLog::where('sentence', 'like', '%gelen bağlantıyla yeniledi%')->exists());
        $this->assertStringNotContainsString($q['token'], json_encode(DB::table('activity_logs')->get()));

        $old = $user->fresh()->password;
        $set();
        $this->assertSame($old, $user->fresh()->password);
    }

    public function test_strangers_and_closed_accounts_get_the_same_answer_and_no_mail(): void
    {
        Mail::fake();
        $this->ask('kimse@example.com');
        $closed = User::factory()->create(['is_active' => false]);
        $this->ask($closed->email);
        $this->travel(2)->minutes();
        $gone = User::factory()->create();
        $gone->delete();
        $this->ask($gone->email);
        Mail::assertNothingSent();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\NewsletterStatus;
use App\Enums\SubscriberStatus;
use App\Mail\SiteMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\Subscriber;
use App\Support\Mailing;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesForms;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use MakesForms;

    private function members(int $count, string $locale = 'tr'): void
    {
        foreach (range(1, $count) as $i) {
            Subscriber::create(['email' => "{$locale}{$i}@example.com", 'locale' => $locale, 'status' => SubscriberStatus::Active, 'source' => 'site', 'confirmed_at' => now()]);
        }
    }

    private function issue(array $data = []): Newsletter
    {
        return Newsletter::create($data + ['subject' => ['tr' => 'Kış bülteni', 'en' => 'Winter news'], 'body' => [$this->text('<p>Merhaba çocuklar</p>', '<p>Hello kids</p>')]])->fresh();
    }

    public function test_nobody_is_a_member_before_confirming(): void
    {
        Mail::fake();
        $this->get('/bulten')->assertOk();
        $this->postJson('/bulten', ['eposta' => 'yok', 'izin' => '1'])->assertUnprocessable()->assertJsonStructure(['hatalar' => ['eposta']]);
        $this->postJson('/bulten', ['eposta' => 'a@example.com'])->assertUnprocessable()->assertJsonStructure(['hatalar' => ['izin']]);
        $first = $this->postJson('/bulten', ['eposta' => ' Elif@Example.com ', 'izin' => '1'])->assertOk()->json('mesaj');

        $s = Subscriber::sole();
        $this->assertSame(['elif@example.com', SubscriberStatus::Waiting], [$s->email, $s->status]);
        $this->assertNotEmpty($s->consent);
        Mail::assertSent(SiteMail::class, fn (SiteMail $m) => $m->hasTo('elif@example.com') && str_contains($m->render(), "/onay/{$s->token}"));

        $this->get("/bulten/onay/{$s->token}")->assertOk()->assertSee('noindex')->assertSee('elif@example.com');
        $this->assertSame(SubscriberStatus::Waiting, $s->fresh()->status);
        $this->post("/bulten/onay/{$s->token}")->assertRedirect();
        $this->assertSame(SubscriberStatus::Active, $s->fresh()->status);

        // Üye olan adres yeniden yazılınca aynı cevap gelir, e-posta gitmez
        $this->assertSame($first, $this->postJson('/bulten', ['eposta' => 'elif@example.com', 'izin' => '1'])->assertOk()->json('mesaj'));
        Mail::assertSent(SiteMail::class, 1);

        $this->get("/bulten/cikis/{$s->token}")->assertOk();
        $this->assertSame(SubscriberStatus::Active, $s->fresh()->status);
        $this->post("/bulten/cikis/{$s->token}", ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertSame(SubscriberStatus::Left, $s->fresh()->status);
        $this->get('/bulten/cikis/'.str_repeat('0', 48))->assertNotFound();
        $this->assertNotSame('', t('menu.newsletter'));
    }

    public function test_form_is_hidden_when_membership_is_closed(): void
    {
        $this->section('bulten', ['baslik' => ['tr' => 'Şişede mektup']]);
        $this->get('/')->assertSee('form-bulten');
        Settings::save(['newsletter.open' => false], 'bülten');
        $this->get('/')->assertDontSee('form-bulten')->assertDontSee('href="/bulten"', false);
        $this->get('/bulten')->assertNotFound();
        $this->postJson('/bulten', ['eposta' => 'a@example.com', 'izin' => '1'])->assertNotFound();
    }

    public function test_home_letter_shows_the_newest_published_book(): void
    {
        $this->section('bulten', ['baslik' => ['tr' => 'Denizden <i>mektup</i>', 'en' => null]]);

        // hiç kitap yokken mektup boş kalmaz
        $this->get('/')->assertOk()->assertSee('data-sise', false)->assertSee('Denizden &lt;i&gt;mektup&lt;/i&gt;', false)->assertSee(t('sise.kitapsiz'))->assertDontSee(t('sise.yeni_kitap'));

        $this->book(['title' => 'Eski kitap', 'released_on' => '2020-01-01']);
        $new = $this->book(['title' => 'Yeni <b>kitap</b>', 'title_en' => 'New <b>book</b>', 'released_on' => '2021-01-01']);
        $this->book(['title' => 'Taslak kitap', 'released_on' => '2022-01-01', 'is_published' => false]);
        $letter = fn (string $path) => Str::between($this->get($path)->assertOk()->getContent(), 'class="sisemektup"', 'denizmektup');

        $html = $letter('/');
        $this->assertStringContainsString('Yeni &lt;b&gt;kitap&lt;/b&gt;', $html);
        $this->assertStringContainsString('/'.$new->fresh()->slug, $html);
        $this->assertStringNotContainsString('Eski kitap', $html);
        $this->assertStringNotContainsString('Taslak kitap', $html);
        $english = $letter('/en');
        $this->assertStringContainsString('Our newest book', $english);
        $this->assertStringContainsString('New &lt;b&gt;book&lt;/b&gt;', $english);

        // teşekkür yazısı yalnız ana sayfadaki mektupta; bülten sayfasının formu eskisi gibi
        $this->get('/')->assertSee(t('sise.yolda'))->assertSee('name="izin"', false);
        $this->get('/bulten')->assertOk()->assertSee('form-bulten')->assertDontSee(t('sise.yolda'));
    }

    public function test_newsletter_goes_once_to_confirmed_members_in_their_language(): void
    {
        Mail::fake();
        $this->members(2);
        $this->members(1, 'en');
        Subscriber::create(['email' => 'bekleyen@example.com', 'locale' => 'tr', 'status' => SubscriberStatus::Waiting, 'source' => 'site', 'asked_at' => now()]);
        $n = $this->issue();
        $this->assertSame(3, Mailing::start($n));
        Subscriber::where('email', 'tr2@example.com')->first()->update(['status' => SubscriberStatus::Left]);

        $this->artisan('bulten:gonder')->assertSuccessful();
        $this->artisan('bulten:gonder')->assertSuccessful();
        Mail::assertSent(SiteMail::class, 2);
        $token = Subscriber::where('email', 'en1@example.com')->value('token');
        Mail::assertSent(SiteMail::class, fn (SiteMail $m) => $m->hasTo('en1@example.com') && str_contains($m->render(), 'Hello kids') && str_contains($m->render(), $token));
        $this->assertSame([NewsletterStatus::Sent, ['toplam' => 3, 'gitti' => 2, 'hata' => 0, 'sirada' => 0]], [$n->fresh()->status, Mailing::counts($n)]);
        $this->expectException(ValidationException::class);
        Mailing::start($n->fresh());
    }

    public function test_hourly_limit_pause_and_interruption(): void
    {
        Mail::fake();
        $this->account('bulten', ['per_hour' => 60]);
        $this->members(5);
        Mailing::start($n = $this->issue());
        $this->assertSame(2, Mailing::run());
        Mailing::pause($n->fresh(), true);
        $this->assertSame(0, Mailing::run());
        Mailing::pause($n->fresh(), false);

        // Yarıda kesilen gönderim ikinci kez denenmez
        NewsletterDelivery::where('status', 'sirada')->first()->update(['status' => 'gidiyor']);
        $this->assertSame(2, Mailing::run());
        $this->assertSame(0, Mailing::run());
        $this->assertSame(['toplam' => 5, 'gitti' => 4, 'hata' => 1, 'sirada' => 0], Mailing::counts($n));
        $this->assertSame(NewsletterStatus::Sent, $n->fresh()->status);
    }

    public function test_broken_account_keeps_members_in_the_queue(): void
    {
        $this->account('bulten', ['host' => '127.0.0.1', 'port' => 1]);
        $this->members(3);
        Mailing::start($n = $this->issue());
        $this->assertSame(0, Mailing::run());
        $this->assertSame(3, Mailing::counts($n)['sirada']);
        $this->assertStringContainsString('Sunucuya ulaşılamadı', $n->fresh()->problem);
        $this->assertSame(NewsletterStatus::Sending, $n->fresh()->status);
    }

    public function test_empty_newsletters_and_empty_lists_are_refused(): void
    {
        foreach ([fn () => Mailing::start($this->issue()), function () {
            $this->members(1);
            Mailing::start($this->issue(['body' => []]));
        }] as $try) {
            try {
                $try();
                $this->fail('Gönderilmemeliydi');
            } catch (ValidationException) {
                $this->assertSame(0, NewsletterDelivery::count());
            }
        }
    }

    public function test_unconfirmed_addresses_are_forgotten(): void
    {
        Subscriber::create(['email' => 'a@example.com', 'locale' => 'tr', 'status' => SubscriberStatus::Waiting, 'source' => 'site', 'asked_at' => now()->subDays(31)]);
        $this->members(1);
        $this->artisan('veri:temizle')->assertSuccessful();
        $this->assertSame(['tr1@example.com'], Subscriber::withTrashed()->pluck('email')->all());
    }
}

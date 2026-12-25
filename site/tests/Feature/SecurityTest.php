<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Pages\MailSettings;
use App\Filament\Pages\Security;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Form;
use App\Models\MailAccount;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\PageCache;
use App\Support\Shield;
use App\Support\Visits;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

/** Saldırı denemeleri: her engelin kendi denemesi var, engel kalkarsa burası kırılır */
class SecurityTest extends TestCase
{
    use MakesBooks;

    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/140.0';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->withHeader('User-Agent', self::AGENT);
    }

    private function seen(string $kind): int
    {
        return (int) DB::table('attack_counts')->where('kind', $kind)->sum('count');
    }

    private function comment(array $headers = []): int
    {
        static $n = 0;
        $book = $this->book(['title' => 'Kitap '.++$n]);

        return $this->postJson("/yorum/kitap/{$book->id}", ['ad' => 'Okur', 'yorum' => "Güzel kitap {$n}", 'yetiskin' => 1], $headers)->status();
    }

    public function test_other_sites_cannot_send_our_forms(): void
    {
        $this->assertSame(403, $this->comment(['Origin' => 'https://kotu.example', 'Sec-Fetch-Site' => 'cross-site']));
        $this->assertSame(403, $this->comment(['Origin' => 'https://kotu.example']));
        $this->assertSame(403, $this->comment(['Origin' => 'null']));
        $this->assertSame(403, $this->comment(['Origin' => 'https://alt.localhost', 'Sec-Fetch-Site' => 'same-site']));
        $this->assertSame(0, Comment::count());
        $this->assertSame(1, $this->seen('yabanci')); // aynı adresten gelenler dakikada bir sayılır
        $this->post('/sayac', ['yol' => '/'], ['Origin' => 'https://kotu.example'])->assertForbidden();
        $this->post('/bulten', [], ['Origin' => 'https://kotu.example'])->assertForbidden()->assertSee('Bu isteği kabul edemedik');

        $this->assertSame(200, $this->comment(['Origin' => 'http://localhost', 'Sec-Fetch-Site' => 'same-origin']));
        $this->assertSame(200, $this->comment(['Origin' => 'http://localhost']));
        $this->assertSame(200, $this->comment()); // bu bilgiyi göndermeyen eski tarayıcı
    }

    public function test_mail_programs_can_still_unsubscribe(): void
    {
        $s = Subscriber::create(['email' => 'okur@example.com', 'locale' => 'tr', 'status' => 'uye', 'source' => 'site', 'consent' => 'x']);
        $this->post(lroute('newsletter.leave', $s->token), ['List-Unsubscribe' => 'One-Click'], ['Origin' => 'https://mail.example', 'Sec-Fetch-Site' => 'cross-site'])->assertOk();
        $this->assertNotNull($s->fresh()->left_at);
    }

    public function test_broken_input_never_breaks_the_site(): void
    {
        foreach (['yol', 'ara', 'kaynak', 'utm', 'once', 'sure', 'bulunan'] as $field) {
            foreach ([['x'], ['a' => ['b' => 'x']], '1e999', str_repeat('9', 40), "\xff\xfe", str_repeat('A', 60000)] as $value) {
                $this->post('/sayac', [$field => $value] + ['yol' => '/'])->assertNoContent();
            }
        }
        $huge = str_repeat('9', 25);
        $this->get("/git/baski/{$huge}")->assertNotFound();
        $this->postJson("/form/{$huge}")->assertNotFound();
        $this->postJson("/yorum/kitap/{$huge}")->assertNotFound();
        $book = $this->book();
        foreach ([$huge, '-1', "1' OR 1=1"] as $edition) {
            $this->get("/kitaplar/{$book->slug}?baski=".urlencode($edition))->assertOk();
        }
        $this->get("/kitaplar/{$book->slug}?baski[]=1&signature[]=x")->assertOk();
    }

    public function test_made_up_addresses_do_not_fill_the_disk(): void
    {
        config(['panel.page_cache' => true]);
        $slug = $this->book(['title' => 'Vakvak'])->slug;
        $this->get("/kitaplar/{$slug}")->assertOk()->assertHeaderMissing('X-Sayfa');
        $this->get("/kitaplar/{$slug}")->assertHeader('X-Sayfa', 'hazir');
        $this->get("/kitaplar/{$slug}?utm_source=instagram&fbclid=x")->assertHeader('X-Sayfa', 'hazir');
        for ($i = 0; $i < 2; $i++) {
            $this->get('/kitaplar/%'.bin2hex($slug[0]).substr($slug, 1))->assertOk()->assertHeaderMissing('X-Sayfa');
        }
        $this->assertSame('var', PageCache::remember('ziyaret.deneme', fn () => 'var'));
        $this->assertNull(Visits::page('/kitaplar/uydurma-kitap'));
        $this->assertNull(Cache::get('ziyaret.kitap.'.md5('uydurma-kitap')));
        $this->assertNotNull(Visits::page("/kitaplar/{$slug}"));
    }

    public function test_fake_cookies_open_no_session_and_forms_leave_none(): void
    {
        config(['session.driver' => 'database']);
        $name = config('session.cookie');
        $this->withUnencryptedCookie($name, 'uydurma')->get('/kitaplar?q=a')->assertOk()->assertCookieMissing($name);
        $this->get('/iletisim?form=hata-1');
        $this->assertSame(0, DB::table('sessions')->count());
        $book = $this->book();
        $this->postJson("/yorum/kitap/{$book->id}", ['ad' => 'Okur', 'yorum' => 'Güzel kitap', 'yetiskin' => 1])->assertOk()->assertCookieMissing($name);
        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_one_address_cannot_flood_the_site_but_ready_pages_stay_open(): void
    {
        config(['panel.page_cache' => true]);
        $this->get('/kitaplar')->assertOk();
        RateLimiter::increment('kalkan:sayfa:'.Shield::who(request()), 60, Shield::PAGES);
        $this->get('/kitaplar?q=a')->assertStatus(429)->assertSee('Biraz yavaşlayalım')->assertHeader('Retry-After');
        $this->get('/en/books?q=a')->assertStatus(429)->assertSee('Let’s slow down a little', false);
        $this->get('/kitaplar')->assertOk()->assertHeader('X-Sayfa', 'hazir');
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->get('/kitaplar?q=a')->assertOk();
        $this->assertSame(1, $this->seen('hiz'));

        RateLimiter::increment('kalkan:panel:'.Shield::who(Request::create('/', server: ['REMOTE_ADDR' => '10.8.8.8'])), 60, Shield::PANEL);
        $this->withServerVariables(['REMOTE_ADDR' => '10.8.8.8'])->get('/yonetim/login')->assertStatus(429);
    }

    public function test_a_whole_ipv6_home_counts_as_one_address(): void
    {
        $who = fn (string $ip) => Shield::who(Request::create('/', server: ['REMOTE_ADDR' => $ip]));
        $this->assertSame($who('2a02:ff0:1:2::1'), $who('2a02:ff0:1:2:ffff:eeee:1:9'));
        $this->assertNotSame($who('2a02:ff0:1:2::1'), $who('2a02:ff0:1:3::1'));
        $this->assertSame($who('10.0.0.1'), $who('::ffff:10.0.0.1'));
        $this->assertNotSame($who('10.0.0.1'), $who('10.0.0.2'));
        $this->assertStringNotContainsString('10.0.0.1', $who('10.0.0.1'));
    }

    public function test_fake_visitors_and_sources_cannot_ruin_the_reports(): void
    {
        for ($i = 0; $i < 170; $i++) {
            $this->post('/sayac', ['yol' => '/', 'utm' => "reklam {$i}"], ['User-Agent' => self::AGENT." Sahte/{$i}"])->assertNoContent();
        }
        $this->assertSame(150, (int) DB::table('visit_counts')->where('kind', 'toplam')->sum('visitors'));
        $this->assertLessThanOrEqual(81, DB::table('visit_counts')->where('kind', 'kaynak')->count());
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->post('/sayac', ['yol' => '/', 'kaynak' => 'google.com']);
        $this->assertSame(151, (int) DB::table('visit_counts')->where('kind', 'toplam')->sum('visitors'));
    }

    public function test_the_disk_cannot_be_filled_with_uploads(): void
    {
        Storage::fake('local');
        $form = Form::create(['name' => 'Başvuru', 'title' => ['tr' => 'Başvuru'], 'is_open' => true, 'fields' => [['id' => 'dosya1', 'type' => 'dosya', 'label' => ['tr' => 'Dosya'], 'required' => true]]]);
        $send = fn (UploadedFile $f) => $this->post("/form/{$form->id}", ['yetiskin' => 1, 'f_dosya1' => $f], ['Accept' => 'application/json']);
        $pdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n{$name}");

        $send($pdf('bir.pdf'))->assertOk();
        RateLimiter::increment('form:'.Shield::who(request()).':mb', 86400, 200);
        $send($pdf('iki.pdf'))->assertStatus(429);
        $this->assertDatabaseCount('form_submissions', 1);

        $send(UploadedFile::fake()->createWithContent('masum.pdf', '<?php system($_GET["c"]);'))->assertStatus(422);
        $this->assertSame(1, $this->seen('dosya'));
    }

    public function test_weak_passwords_are_refused(): void
    {
        $ok = fn (string $password, array $who = []) => Validator::make(['password' => $password] + $who, ['password' => Password::default()])->passes();
        foreach (['Kisa1', 'yalnizharfler', '123456789012', 'Destekcocuk2026', 'DestekCocuk12345', 'P4rola123456!', 'Qwerty123456', 'Galatasaray1905', 'aaaaaa111111', 'abcdefgh12345', 'Yonetici2026!!', '1q2w3e4r5t6y', 'Haziran-2026-Yeni', 'Şifrem123456'] as $weak) {
            $this->assertFalse($ok($weak), "{$weak} kabul edildi");
        }
        $this->assertFalse($ok('BurcuYildiz1987', ['name' => 'Burcu Yıldız']));
        $this->assertFalse($ok('Sedefli2026xyz', ['data' => ['email' => 'sedefli@ornek.com']]));
        foreach (['Lamba-Kayik-Cetvel-7', 'mavi42kaplumbaga', 'Zk8!vPq2#rTn5', 'yagmurlu 3 sandalye'] as $good) {
            $this->assertTrue($ok($good, ['name' => 'Burcu Yıldız', 'email' => 'burcu@ornek.com']), "{$good} geri çevrildi");
        }
    }

    public function test_important_actions_ask_for_the_own_password(): void
    {
        $this->asSuper();
        $data = ['name' => 'Yeni Kişi', 'email' => 'yeni@ornek.com', 'role' => 'admin', 'is_active' => true, 'password' => 'Lamba-Kayik-77'];
        $page = fn () => Livewire::test(ManageUsers::class);
        $page()->callAction('create', $data)->assertHasActionErrors(['own_password']);
        for ($i = 0; $i < 5; $i++) {
            $page()->callAction('create', $data + ['own_password' => "yanlis{$i}"])->assertHasActionErrors(['own_password']);
        }
        // Beş yanlıştan sonra doğrusu da bekletilir
        $page()->callAction('create', $data + ['own_password' => 'Deneme12345'])->assertHasActionErrors(['own_password']);
        $this->assertSame(1, User::count());
        $this->assertSame(5, $this->seen('sifre'));
        $this->travel(16)->minutes();
        $page()->callAction('create', $data + ['own_password' => 'Deneme12345'])->assertHasNoActionErrors();
        $this->assertSame(2, User::count());

        Livewire::test(MailSettings::class)->fillForm(['bildirim.host' => 'smtp.kotu.example', 'bildirim.username' => 'x', 'bildirim.from_address' => 'x@ornek.com'])->call('save')->assertHasFormErrors(['own_password']);
        $this->assertNull(MailAccount::where('kind', 'bildirim')->value('host'));
        $this->assertStringNotContainsString('Deneme12345', ActivityLog::all()->toJson());
    }

    public function test_temporary_password_cannot_press_buttons_on_other_screens(): void
    {
        $user = $this->asAdmin();
        preg_match_all('/wire:snapshot="([^"]+)"/', $this->get('/yonetim/tema')->getContent(), $found);
        $screen = collect($found[1])->map(fn ($s) => html_entity_decode($s, ENT_QUOTES))->first(fn ($s) => str_contains($s, 'ThemeSettings'));
        $this->assertNotNull($screen);
        $user->forceFill(['must_change_password' => true])->save();
        $before = DB::table('activity_logs')->count();
        $this->postJson(app('livewire')->getUpdateUri(), ['components' => [['snapshot' => $screen, 'updates' => (object) [], 'calls' => [['path' => '', 'method' => 'save', 'params' => []]]]]], ['X-Livewire' => '1'])
            ->assertRedirect(filament()->getProfileUrl());
        $this->assertSame($before, DB::table('activity_logs')->count());
    }

    public function test_locking_out_the_real_admin_does_not_work(): void
    {
        $user = User::factory()->create(['email' => 'ali@ornek.com']);
        $try = fn (string $password) => Livewire::test(Login::class)->fillForm(['email' => 'ali@ornek.com', 'password' => $password])->call('authenticate');
        $try('Deneme12345')->assertHasNoFormErrors();
        auth()->logout();
        RateLimiter::increment('giris:'.hash('sha256', 'ali@ornek.com'), 900, 20); // başka adreslerden 20 yanlış
        $try('Deneme12345')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        RateLimiter::increment('giris:'.hash('sha256', 'ali@ornek.com'), 900, 20);
        Cache::forget('giris-tanidik:'.hash('sha256', 'giris:'.hash('sha256', 'ali@ornek.com').Shield::who(request()))); // tanınmayan adres
        $try('Deneme12345')->assertHasErrors(['data.email']);
        $this->assertGuest();
        $this->assertSame(1, $this->seen('kilit'));
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        RateLimiter::increment('giris-adres:'.Shield::who(request()), 900, Login::PER_ADDRESS);
        User::factory()->create(['email' => 'ali@ornek.com']);
        Livewire::test(Login::class)->fillForm(['email' => 'ali@ornek.com', 'password' => 'Deneme12345'])->call('authenticate')->assertHasErrors(['data.email']);
        $this->assertGuest();
    }

    public function test_suspicious_tries_are_counted_without_identity(): void
    {
        foreach (['/.env', '/wp-login.php', '/yedek.sql', '/phpmyadmin/index', '/a/b/c.php'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/.git/config')->assertSee('404')->assertDontSee('<html', false);
        $this->assertSame(1, $this->seen('tarama'));
        $this->travel(2)->minutes();
        $this->get('/wp-admin/')->assertNotFound();
        $this->assertSame(2, $this->seen('tarama'));
        $this->get('/olmayan-sayfa')->assertNotFound()->assertSee('<html', false);
        $this->assertSame(2, $this->seen('tarama'));

        $this->get('/kitaplar?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->assertSame(1, $this->seen('kod'));
        $this->get('/kitaplar?q='.urlencode('Piko ve 3 arkadaşı or 5'))->assertOk();
        $this->assertSame(1, $this->seen('kod'));

        $book = $this->book();
        $this->postJson("/yorum/kitap/{$book->id}", ['ad' => 'Robot', 'yorum' => 'Merhaba', 'yetiskin' => 1, 'site' => 'x'])->assertOk();
        $this->assertSame([1, 0], [$this->seen('robot'), Comment::count()]);

        // Kim olduğu hiçbir yerde durmaz
        $this->assertSame(['day', 'hour', 'kind', 'count'], Schema::getColumnListing('attack_counts'));
        $this->travel(Shield::DAYS + 1)->days();
        $this->assertGreaterThan(0, Shield::prune());
        $this->assertDatabaseCount('attack_counts', 0);
    }

    public function test_security_screen_shows_real_numbers_to_super_admins_only(): void
    {
        $this->asAdmin();
        $this->get('/yonetim/guvenlik')->assertForbidden();
        $this->assertSame(1, $this->seen('yetki'));
        $this->get('/yonetim')->assertDontSee('hatalı panel girişi');
        $this->flushSession();

        $this->asSuper();
        Livewire::test(Security::class)->assertSee('Yetkisiz ekran denemesi')->assertSee('Son 24 saat')->assertDontSee('Biri panele girmeye');
        DB::table('attack_counts')->insert(['day' => today()->toDateString(), 'hour' => (int) now()->format('G'), 'kind' => 'giris', 'count' => 57]);
        Livewire::test(Security::class)->assertSee('Biri panele girmeye çalışıyor olabilir')->assertSee('57 hatalı giriş');
        $this->get('/yonetim')->assertSee('57 hatalı panel girişi');
    }

    public function test_panel_is_hidden_from_search_engines_and_not_kept_by_the_browser(): void
    {
        $r = $this->get('/yonetim/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertNull($this->get('/')->headers->get('X-Robots-Tag'));
    }
}

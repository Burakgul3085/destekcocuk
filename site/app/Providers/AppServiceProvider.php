<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Comment;
use App\Models\Edition;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Models\SceneVersion;
use App\Models\Series;
use App\Models\ShopClick;
use App\Models\Subscriber;
use App\Models\TranslationState;
use App\Models\User;
use App\Notifications\PasswordLink;
use App\Policies\ContentPolicy;
use App\Rules\NotGuessable;
use App\Support\Activity;
use App\Support\MediaStore;
use App\Support\PageCache;
use App\Support\Shield;
use App\Support\Translation\Engine;
use App\Support\Translation\Translator;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /** Değişince sitedeki sayfaları etkilemeyen kayıtlar */
    private const NOT_ON_SITE = [ActivityLog::class, ShopClick::class, User::class, FormSubmission::class, Subscriber::class, Newsletter::class, NewsletterDelivery::class, TranslationState::class];

    public function register(): void
    {
        $this->app->bind(Engine::class, fn ($app) => $app->make(config('ceviri.engine')));
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Password::defaults(fn () => Password::min(12)->letters()->numbers()->rules([new NotGuessable]));
        Shield::limits();

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Yazı düzenleyicide tablo hücresi ya da iç içe liste 20 basamaktan derindedir; varsayılan 10 ile böyle bir sayfa kaydedilemez
        config(['livewire.payload.max_nesting_depth' => 60]);
        config(['livewire.temporary_file_upload' => [
            'rules' => ['required', 'file', 'max:'.(MediaStore::MAX_MB * 1024)],
            'middleware' => 'throttle:yukleme',
        ] + (array) config('livewire.temporary_file_upload')]);

        foreach ([Media::class, Book::class, Edition::class, BookSet::class, Series::class, Colouring::class, AgeGroup::class, Genre::class, Person::class, Post::class, PostCategory::class, Page::class, Comment::class, MenuItem::class, HomeSection::class, SceneVersion::class, Form::class, FormSubmission::class, Subscriber::class, Newsletter::class, Redirect::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        Relation::morphMap(Comment::TYPES);

        // Panelde içerik değişince hazır sayfa kopyaları yenilenir
        Event::listen(['eloquent.saved: *', 'eloquent.deleted: *', 'eloquent.restored: *'], function (string $event, array $data) {
            if (str_starts_with($data[0]::class, 'App\\Models\\') && ! in_array($data[0]::class, self::NOT_ON_SITE, true)) {
                DB::afterCommit(fn () => PageCache::flush());
            }
        });

        // Türkçesi değişen içerik çeviri sırasına girer
        Event::listen(['eloquent.saved: *', 'eloquent.restored: *'], fn (string $event, array $data) => DB::afterCommit(fn () => Translator::note($data[0])) ?? null);
        Event::listen('eloquent.forceDeleted: *', fn (string $event, array $data) => Translator::forget($data[0]));

        // Panelin şifre yenileme e-postası bizim postacıyla gider
        $this->app->bind(ResetPassword::class, PasswordLink::class);
        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            $event->user->forceFill(['must_change_password' => false])->saveQuietly();
            RateLimiter::clear(self::loginKey($event->user->email));
            Activity::write('updated', 'şifresini e-postasına gelen bağlantıyla yeniledi', $event->user, by: $event->user);
        });

        // Yalnız süper yöneticiye açık işler
        Gate::define('super', fn (User $user) => $user->isSuperAdmin());

        Event::listen(Login::class, function (Login $event) {
            RateLimiter::clear(self::loginKey($event->user->email));
            Cache::put(self::knownKey($event->user->email, request()), 1, now()->addDays(60));
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            Activity::write('login', 'panele giriş yaptı', by: $event->user);
        });
        Event::listen(Logout::class, fn (Logout $event) => $event->user && Activity::write('logout', 'panelden çıkış yaptı', by: $event->user));
        Event::listen(Failed::class, function (Failed $event) {
            $email = (string) ($event->credentials['email'] ?? '');
            RateLimiter::hit(self::loginKey($email), 900);
            RateLimiter::hit(self::addressKey(request()), 900);
            Shield::note('giris');

            // Bilinmeyen adres günlüğe yazılmaz: kişi e-posta kutusuna yanlışlıkla şifresini yazmış olabilir
            if ($event->user && RateLimiter::attempts(self::loginKey($email)) <= 20) {
                Activity::write('login_failed', "“{$event->user->name}” hesabına başarısız bir giriş denemesi yapıldı");
            }
        });
    }

    public static function addressKey(Request $request): string
    {
        return 'giris-adres:'.Shield::who($request);
    }

    /** Bu hesaba daha önce bu bağlantıdan başarıyla girilmiş mi? */
    public static function knownKey(string $email, Request $request): string
    {
        return 'giris-tanidik:'.hash('sha256', self::loginKey($email).Shield::who($request));
    }

    public static function loginKey(string $email): string
    {
        return 'giris:'.hash('sha256', mb_strtolower(trim($email), 'UTF-8'));
    }
}

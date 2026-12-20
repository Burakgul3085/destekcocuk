<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Comment;
use App\Models\Edition;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\SceneVersion;
use App\Models\Series;
use App\Models\ShopClick;
use App\Models\User;
use App\Policies\ContentPolicy;
use App\Support\Activity;
use App\Support\MediaStore;
use App\Support\PageCache;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        config(['livewire.temporary_file_upload' => [
            'rules' => ['required', 'file', 'max:'.(MediaStore::MAX_MB * 1024)],
            'middleware' => 'throttle:300,1',
        ] + (array) config('livewire.temporary_file_upload')]);

        foreach ([Media::class, Book::class, Edition::class, BookSet::class, Series::class, AgeGroup::class, Genre::class, Person::class, Post::class, PostCategory::class, Page::class, Comment::class, MenuItem::class, HomeSection::class, SceneVersion::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        Relation::morphMap(Comment::TYPES);

        // Panelde içerik değişince hazır sayfa kopyaları yenilenir
        Event::listen(['eloquent.saved: *', 'eloquent.deleted: *', 'eloquent.restored: *'], function (string $event, array $data) {
            if (str_starts_with($data[0]::class, 'App\\Models\\') && ! in_array($data[0]::class, [ActivityLog::class, ShopClick::class, User::class], true)) {
                DB::afterCommit(fn () => PageCache::flush());
            }
        });

        // Yalnız süper yöneticiye açık işler
        Gate::define('super', fn (User $user) => $user->isSuperAdmin());

        Event::listen(Login::class, function (Login $event) {
            RateLimiter::clear(self::loginKey($event->user->email));
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            Activity::write('login', 'panele giriş yaptı', by: $event->user);
        });
        Event::listen(Logout::class, fn (Logout $event) => $event->user && Activity::write('logout', 'panelden çıkış yaptı', by: $event->user));
        Event::listen(Failed::class, function (Failed $event) {
            $email = (string) ($event->credentials['email'] ?? '');
            RateLimiter::hit(self::loginKey($email), 900);

            // Bilinmeyen adres günlüğe yazılmaz: kişi e-posta kutusuna yanlışlıkla şifresini yazmış olabilir
            if ($event->user && RateLimiter::attempts(self::loginKey($email)) <= 20) {
                Activity::write('login_failed', "“{$event->user->name}” hesabına başarısız bir giriş denemesi yapıldı");
            }
        });
    }

    public static function loginKey(string $email): string
    {
        return 'giris:'.hash('sha256', mb_strtolower(trim($email), 'UTF-8'));
    }
}

<?php

namespace App\Support;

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
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Çöp kutusu: silinebilen bütün türler tek listede. Yeni tür eklemek için TYPES'a yazmak yeterli. */
class Trash
{
    public const DAYS = 30;

    /** @var array<string, class-string<Model>> */
    public const TYPES = [
        'kitap' => Book::class, 'baski' => Edition::class, 'seri' => Series::class, 'set' => BookSet::class, 'yas' => AgeGroup::class, 'tur' => Genre::class, 'boyama' => Colouring::class,
        'kisi' => Person::class, 'yazi' => Post::class, 'kategori' => PostCategory::class, 'sayfa' => Page::class, 'yorum' => Comment::class,
        'form' => Form::class, 'basvuru' => FormSubmission::class, 'uye' => Subscriber::class, 'bulten' => Newsletter::class,
        'menu' => MenuItem::class, 'bolum' => HomeSection::class, 'gorsel' => Media::class, 'yonetici' => User::class,
    ];

    /** Yöneticiyi yalnız süper yönetici görür ve geri yükler. */
    public static function types(?User $user): array
    {
        return array_filter(self::TYPES, fn ($class) => $class !== User::class || $user?->isSuperAdmin());
    }

    /** @return Collection<string, array<string, mixed>> */
    public static function items(?User $user): Collection
    {
        return collect(self::types($user))
            ->flatMap(fn ($class, $type) => $class::onlyTrashed()->when($class === Edition::class, fn ($q) => $q->with('book'))->latest('deleted_at')->get()->mapWithKeys(fn ($m) => ["{$type}-{$m->getKey()}" => [
                'key' => "{$type}-{$m->getKey()}",
                'type' => $class::trashLabel(),
                'title' => method_exists($m, 'trashTitle') ? $m->trashTitle() : $m->activityTitle(),
                'deleted_at' => $m->deleted_at,
                'days_left' => max(0, (int) ceil(now()->diffInDays($m->deleted_at->copy()->addDays(self::DAYS), false))),
            ]]))
            ->sortByDesc('deleted_at');
    }

    public static function find(string $key, ?User $user): ?Model
    {
        [$type, $id] = explode('-', $key, 2) + [1 => null];
        $class = self::types($user)[$type] ?? null;

        return $class ? $class::onlyTrashed()->find($id) : null;
    }

    public static function prune(): int
    {
        $count = 0;

        foreach (self::TYPES as $class) {
            $class::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::DAYS))->eachById(function (Model $model) use (&$count) {
                $model->forceDelete();
                $count++;
            });
        }

        return $count;
    }
}

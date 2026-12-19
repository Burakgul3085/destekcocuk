<?php

namespace App\Support;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Çöp kutusu: silinebilen bütün türler tek listede. Yeni tür eklemek için TYPES'a yazmak yeterli. */
class Trash
{
    public const DAYS = 30;

    /** @var array<string, class-string<Model>> */
    public const TYPES = ['gorsel' => Media::class, 'yonetici' => User::class];

    /** Yöneticiyi yalnız süper yönetici görür ve geri yükler. */
    public static function types(?User $user): array
    {
        return array_filter(self::TYPES, fn ($class) => $class !== User::class || $user?->isSuperAdmin());
    }

    /** @return Collection<string, array<string, mixed>> */
    public static function items(?User $user): Collection
    {
        return collect(self::types($user))
            ->flatMap(fn ($class, $type) => $class::onlyTrashed()->latest('deleted_at')->get()->mapWithKeys(fn ($m) => ["{$type}-{$m->getKey()}" => [
                'key' => "{$type}-{$m->getKey()}",
                'type' => $class::trashLabel(),
                'title' => $m->activityTitle(),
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

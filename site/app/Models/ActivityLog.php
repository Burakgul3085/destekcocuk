<?php

namespace App\Models;

use App\Support\Activity;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Yazılır ve okunur; değiştirilemez. Silmenin tek yolu clear(): kimin kaç kaydı sildiği günlükte kalır. */
#[Unguarded]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** Günlüğün silindiğini söyleyen kayıt; kendisi silinemez */
    public const CLEARED = 'cleared';

    protected $casts = ['changes' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('İşlem günlüğü değiştirilemez.'));
        static::deleting(fn () => throw new LogicException('İşlem günlüğü tek tek silinemez; clear() kullanın.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @param iterable<int|string> $ids @return int silinen kayıt sayısı */
    public static function clear(iterable $ids): int
    {
        return DB::transaction(function () use ($ids) {
            $count = 0;
            $dates = collect();
            foreach (collect($ids)->unique()->chunk(1000) as $part) {
                $rows = static::query()->toBase()->whereIn('id', $part)->where('event', '!=', self::CLEARED);
                $range = (clone $rows)->selectRaw('MIN(created_at) AS ilk, MAX(created_at) AS son')->first();
                $dates->push($range->ilk, $range->son);
                $count += $rows->delete();
            }
            if ($count) {
                [$from, $to] = [$dates->filter()->min(), $dates->filter()->max()];
                $days = collect([$from, $to])->map(fn ($d) => Carbon::parse($d)->format('d.m.Y'))->unique()->join(' – ');
                Activity::write(self::CLEARED, "işlem günlüğünden {$count} kaydı kalıcı olarak sildi (tarihi: {$days})");
            }

            return $count;
        });
    }
}

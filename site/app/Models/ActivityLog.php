<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Yazılır ve okunur; değiştirilemez, silinemez. */
#[Unguarded]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['changes' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('İşlem günlüğü değiştirilemez.'));
        static::deleting(fn () => throw new LogicException('İşlem günlüğü silinemez.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

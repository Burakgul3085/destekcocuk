<?php

namespace App\Models;

use App\Enums\CommentStatus;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/** Ziyaretçi yorumu. Onaylanmadan sitede görünmez. */
#[Fillable(['commentable_type', 'commentable_id', 'name', 'body', 'locale', 'status'])]
class Comment extends Model
{
    use RecordsActivity, Trashable;

    /** @var array<string, class-string<Model>> */
    public const TYPES = ['kitap' => Book::class, 'yazi' => Post::class];

    protected $casts = ['status' => CommentStatus::class];

    public function commentable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function activityTitle(): string
    {
        return $this->name.': '.Str::limit(preg_replace('/\s+/u', ' ', $this->body), 60);
    }

    public static function activityNoun(): string
    {
        return 'yorumu';
    }

    public static function activityFields(): array
    {
        return ['name' => 'Yazan', 'body' => 'Yorum', 'status' => 'Durum'];
    }

    public static function trashLabel(): string
    {
        return 'Yorum';
    }
}

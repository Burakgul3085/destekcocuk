<?php

namespace App\Models\Concerns;

use App\Enums\CommentStatus;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Altına yorum yazılabilen içerik (kitap, blog yazısı) */
trait HasComments
{
    /** Veritabanındaki tür adı: kitap, yazi */
    abstract public static function commentType(): string;

    abstract public function commentsOpen(): bool;

    protected static function bootHasComments(): void
    {
        static::forceDeleting(function ($model) {
            $model->comments()->withTrashed()->get()->each->forceDelete();
        });
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'commentable_id')->where('commentable_type', static::commentType());
    }

    public function approvedComments(): HasMany
    {
        return $this->comments()->where('status', CommentStatus::Approved)->latest('id');
    }
}

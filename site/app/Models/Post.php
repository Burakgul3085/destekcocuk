<?php

namespace App\Models;

use App\Models\Concerns\HasComments;
use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Blocks;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'excerpt', 'body', 'post_category_id', 'cover_id', 'author', 'is_published', 'published_at', 'comments_open', 'source'])]
class Post extends Model
{
    use HasComments, HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    protected $casts = ['title' => 'array', 'excerpt' => 'array', 'body' => 'array', 'is_published' => 'boolean', 'published_at' => 'datetime', 'comments_open' => 'boolean'];

    public static function translatable(): array
    {
        return ['title', 'excerpt', 'body', 'seo'];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if ($post->is_published && ! $post->published_at) {
                $post->published_at = now();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
    }

    /** Sitede görünen: yayında olan ve günü gelmiş */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->is_published && ! $this->trashed() && $this->published_at?->isPast();
    }

    public function label(): string
    {
        return $this->localized('title');
    }

    /** Özet girilmemişse yazının ilk cümleleri */
    public function summary(int $length = 170): string
    {
        return Str::limit($this->localized('excerpt') ?: Blocks::plain($this->body ?? [], headings: false), $length);
    }

    public function minutes(): int
    {
        return max(1, (int) ceil(count(preg_split('/\s+/u', Blocks::plain($this->body ?? []), -1, PREG_SPLIT_NO_EMPTY)) / 180));
    }

    public function draftUrl(): string
    {
        return URL::temporarySignedRoute('tr.posts.show', now()->addHour(), ['slug' => $this->slug]);
    }

    public static function commentType(): string
    {
        return 'yazi';
    }

    public function commentsOpen(): bool
    {
        return $this->comments_open;
    }

    public function activityTitle(): string
    {
        return $this->localized('title', 'tr');
    }

    public static function activityNoun(): string
    {
        return 'blog yazısını';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü',
            'title' => 'Başlık', 'excerpt' => 'Özet', 'body' => 'Yazı', 'author' => 'Yazan', 'cover_id' => 'Kapak görseli', 'is_published' => 'Yayında',
            'published_at' => 'Yayın zamanı', 'comments_open' => 'Yoruma açık', 'slug' => 'Adres',
        ];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'cover_id' => $value ? Media::withTrashed()->find($value)?->name : null,
            'body' => Blocks::plain((array) $value, 'tr'),
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Blog yazısı';
    }
}

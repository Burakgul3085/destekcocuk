<?php

namespace App\Models;

use App\Support\PageStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Sitede çevrilebilen iç sayfa. Filigransız aslı herkese kapalı klasörde durur. */
#[Fillable(['sort'])]
class PreviewPage extends Model
{
    protected static function booted(): void
    {
        static::deleted(fn (PreviewPage $page) => PageStore::forget($page));
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class)->withTrashed();
    }

    /** @param 'buyuk'|'kucuk' $size */
    public function url(string $size = 'buyuk'): string
    {
        return Storage::disk(PageStore::PUBLIC)->url("sayfa/{$this->folder}/{$size}.webp").'?v='.$this->updated_at->timestamp;
    }
}

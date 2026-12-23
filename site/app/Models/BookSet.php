<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SoldInShop;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Theme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Set ayrı bir üründür; içindeki kitaplara bağlanır. */
#[Fillable(['name', 'name_en', 'slug', 'description', 'isbn', 'price', 'list_price', 'stock', 'shop_url', 'cover_id', 'color', 'is_published', 'sort'])]
class BookSet extends Model
{
    use HasFactory, HasLocales, HasSeo, HasSlug, RecordsActivity, SoldInShop, Translates, Trashable;

    protected $casts = ['description' => 'array', 'is_published' => 'boolean'];

    protected $attributes = ['stock' => 'in_stock'];

    public static function translatable(): array
    {
        return ['description', 'seo'];
    }

    protected static function booted(): void
    {
        static::creating(function (BookSet $set) {
            $set->sort ??= (int) static::max('sort') + 1;
        });
    }

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)->orderByPivot('id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : $this->name;
    }

    /** @return list<string> */
    public function tones(): array
    {
        return Theme::tones($this->color ?: $this->cover?->color ?: $this->books->first()?->edition()?->front?->color);
    }

    /** Kitapları tek tek almaya göre kazanç; bir kitabın bile fiyatı bilinmiyorsa hesaplanmaz */
    public function gain(): ?float
    {
        $prices = $this->books->map(fn (Book $book) => $book->edition('tr')?->price);
        if ($this->price === null || $prices->isEmpty() || $prices->contains(null)) {
            return null;
        }
        $saving = round($prices->sum(fn ($price) => (float) $price) - (float) $this->price, 2);

        return $saving > 0 ? $saving : null;
    }

    public static function shopType(): string
    {
        return 'set';
    }

    public function shopTitle(): string
    {
        return $this->name;
    }

    public static function activityNoun(): string
    {
        return 'seti';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü', 'name' => 'Ad', 'name_en' => 'İngilizce adı', 'description' => 'Tanıtım', ...self::shopFields(), 'cover_id' => 'Görsel', 'color' => 'Renk', 'is_published' => 'Yayında', 'slug' => 'Adres'];
    }

    public static function trashLabel(): string
    {
        return 'Set';
    }
}

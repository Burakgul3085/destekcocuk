<?php

namespace App\Models;

use App\Enums\Binding;
use App\Enums\Stock;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SoldInShop;
use App\Models\Concerns\Trashable;
use App\Support\Languages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Kitabın bir dildeki baskısı: kapağı, fiyatı, ISBN'i, Dükkan adresi ve önizleme sayfaları kendine aittir. */
#[Fillable([
    'book_id', 'language', 'title', 'description', 'isbn', 'price', 'list_price', 'stock', 'shop_url', 'front_id', 'back_id', 'spine_id',
    'page_count', 'binding', 'width_mm', 'height_mm', 'thickness_mm', 'print_no', 'print_year', 'original_title', 'preview_enabled', 'is_published', 'sort',
])]
class Edition extends Model
{
    use HasFactory, RecordsActivity, SoldInShop, Trashable;

    protected $casts = ['binding' => Binding::class, 'preview_enabled' => 'boolean', 'is_published' => 'boolean', 'width_mm' => 'float', 'height_mm' => 'float', 'thickness_mm' => 'float'];

    protected $attributes = ['stock' => 'in_stock', 'preview_enabled' => true, 'is_published' => true];

    protected static function booted(): void
    {
        static::forceDeleting(function (Edition $edition) {
            $edition->pages()->get()->each->delete();
        });
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function front(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'front_id');
    }

    public function back(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'back_id');
    }

    public function spine(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'spine_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(PreviewPage::class)->orderBy('sort')->orderBy('id');
    }

    /** Rafta aralanan kapağın altından görünen ilk iç sayfa */
    public function firstPage(): HasOne
    {
        return $this->hasOne(PreviewPage::class)->ofMany(['sort' => 'min', 'id' => 'min']);
    }

    public function translators(): BelongsToMany
    {
        return $this->belongsToMany(Person::class);
    }

    public function languageLabel(?string $locale = null): string
    {
        return Languages::name($this->language, $locale);
    }

    /** Künyedeki baskı bilgisi: "5. baskı, 2026"; İngilizce sayfada "5th, 2026". Başka biçimde yazılmışsa olduğu gibi kalır. */
    public function printing(): string
    {
        $no = $this->print_no;

        if (app()->getLocale() === 'en' && preg_match('/^\s*(\d+)\s*\.?\s*(baskı)?\s*$/iu', (string) $no, $m)) {
            $n = (int) $m[1];
            $no = $n.(in_array($n % 100, [11, 12, 13], true) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th'));
        }

        return collect([$no, $this->print_year])->filter()->join(', ');
    }

    /** missing() ile aynı koşullar, liste süzgeci için */
    #[Scope]
    protected function incomplete(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('front_id')->orWhereNull('price')
            ->orWhere(fn ($w) => $w->where('stock', '!=', Stock::SoldOut->value)->where(fn ($u) => $u->whereNull('shop_url')->orWhere('shop_url', ''))));
    }

    /** @return list<string> Panelde uyarı olarak gösterilir; bunlar olmadan kitap sitede eksik görünür */
    public function missing(): array
    {
        return array_values(array_filter([
            $this->front_id ? null : 'ön kapak',
            $this->price === null ? 'fiyat' : null,
            $this->stock !== Stock::SoldOut && blank($this->shop_url) ? 'Dükkan adresi' : null,
        ]));
    }

    public static function shopType(): string
    {
        return 'baski';
    }

    public function shopTitle(): string
    {
        return $this->activityTitle();
    }

    public function activityTitle(): string
    {
        return ($this->book?->title ?? $this->title ?? 'Kitap').' – '.$this->languageLabel('tr');
    }

    public static function activityNoun(): string
    {
        return 'baskıyı';
    }

    public static function activityFields(): array
    {
        return [
            'language' => 'Dil', 'title' => 'Baskının adı', 'description' => 'Baskıya özel tanıtım', ...self::shopFields(), 'page_count' => 'Sayfa sayısı', 'binding' => 'Cilt',
            'width_mm' => 'En', 'height_mm' => 'Boy', 'thickness_mm' => 'Sırt kalınlığı', 'print_no' => 'Baskı', 'print_year' => 'Basım yılı', 'original_title' => 'Özgün adı',
            'front_id' => 'Ön kapak görseli', 'back_id' => 'Arka kapak görseli', 'spine_id' => 'Sırt görseli', 'preview_enabled' => 'Sayfa önizlemesi', 'is_published' => 'Sitede görünsün',
        ];
    }

    public static function trashLabel(): string
    {
        return 'Baskı';
    }
}

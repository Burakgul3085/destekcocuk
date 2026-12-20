<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\Translation\Pronouns;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Yazar, çizer, çevirmen. Profil sayfası kişi bazında açılıp kapanır. */
#[Fillable(['name', 'slug', 'photo_id', 'bio', 'quote', 'pronoun', 'has_profile'])]
class Person extends Model
{
    use HasFactory, HasLocales, HasSeo, HasSlug, RecordsActivity, Translates, Trashable;

    protected $casts = ['bio' => 'array', 'quote' => 'array', 'has_profile' => 'boolean'];

    public static function translatable(): array
    {
        return ['bio', 'quote', 'seo'];
    }

    /** Gerçek bir kişi yanlış anılmasın: he mi she mi olduğu panelde seçilmeden çeviri siteye konmaz */
    public function adaptTranslation(string $english): array
    {
        $fitted = Pronouns::fit($english, $this->pronoun);

        return [$fitted, $fitted === null ? 'İngilizcede “he” mi “she” mi yazılacağını kişinin sayfasından seçin.' : null];
    }

    public function translationOutdated(): bool
    {
        return $this->wasChanged('pronoun');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_id');
    }

    /** Profil sayfası olan: açık ve sitede en az bir kitabı bulunan */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('has_profile', true)->where(fn ($q) => $q->whereHas('books', fn ($b) => $b->published())
            ->orWhereHas('translations', fn ($e) => $e->where('is_published', true)->whereHas('book', fn ($b) => $b->withoutTrashed()->published())));
    }

    /** Profili açıksa sayfası, değilse kitapları */
    public function url(): string
    {
        return $this->has_profile ? lroute('people.show', $this->slug) : lroute('books.index', ['kisi' => $this->slug]);
    }

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)->withPivot('role');
    }

    public function translations(): BelongsToMany
    {
        return $this->belongsToMany(Edition::class);
    }

    public static function activityNoun(): string
    {
        return 'kişiyi';
    }

    public static function activityFields(): array
    {
        return ['seo' => 'Google görünüşü', 'name' => 'Ad soyad', 'photo_id' => 'Fotoğraf', 'bio' => 'Biyografi', 'quote' => 'Kısa söz', 'pronoun' => 'İngilizcede anılışı', 'has_profile' => 'Profil sayfası', 'slug' => 'Adres'];
    }

    public static function trashLabel(): string
    {
        return 'Kişi';
    }
}

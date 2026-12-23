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
use Illuminate\Support\Collection;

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
            ->orWhereHas('liveTranslations'));
    }

    /** Profili açıksa sayfası, değilse kitapları */
    public function url(): string
    {
        return $this->has_profile ? lroute('people.show', $this->slug) : lroute('books.index', ['kisi' => $this->slug]);
    }

    /** Kitaplarındaki görevleri: yazar, cizer, cevirmen (translations_count sayılmış olmalı) @return Collection<int, string> */
    public function roles(): Collection
    {
        $roles = $this->books->pluck('pivot.role')->map(fn ($role) => $role === 'author' ? 'yazar' : 'cizer')->when($this->translations_count, fn ($all) => $all->push('cevirmen'));

        return collect(['yazar', 'cizer', 'cevirmen'])->intersect($roles)->values();
    }

    /** Fotoğrafı olmayan kişinin yerine duran hayvan; kişiler çoğaldıkça gözlük, bere, kulaklık takar @return array{ad: string, resim: string} */
    public function resident(): array
    {
        $name = ['ordek', 'tilki', 'ayi', 'baykus'][$this->id % 4];
        $dress = intdiv($this->id, 4) % 4;

        return ['ad' => $name, 'resim' => $dress ? "/gorsel/sakin/{$name}{$dress}.webp" : "/gorsel/sahne/{$name}.webp"];
    }

    /** Adındaki en uzun parçanın harf sayısı; yazı boyu buna göre küçülür, ad kelime ortasından bölünmez */
    public function longestWord(): int
    {
        return max(array_map(mb_strlen(...), preg_split('/[\s-]+/u', $this->name) ?: ['']));
    }

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)->withPivot('role');
    }

    public function translations(): BelongsToMany
    {
        return $this->belongsToMany(Edition::class);
    }

    /** Sitede görünen kitaplardaki çevirileri */
    public function liveTranslations(): BelongsToMany
    {
        return $this->translations()->where('is_published', true)->whereHas('book', fn ($b) => $b->withoutTrashed()->published());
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

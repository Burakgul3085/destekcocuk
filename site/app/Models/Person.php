<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Yazar, çizer, çevirmen. Profil sayfaları 4. adımda eklenecek. */
#[Fillable(['name', 'slug'])]
class Person extends Model
{
    use HasFactory, HasSlug, RecordsActivity, Trashable;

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
        return ['name' => 'Ad soyad', 'slug' => 'Adres'];
    }

    public static function trashLabel(): string
    {
        return 'Kişi';
    }
}

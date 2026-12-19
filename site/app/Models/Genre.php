<?php

namespace App\Models;

use App\Models\Concerns\IsTaxonomy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Genre extends Model
{
    use HasFactory, IsTaxonomy;

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class);
    }

    public static function activityNoun(): string
    {
        return 'kitap türünü';
    }

    public static function trashLabel(): string
    {
        return 'Kitap türü';
    }
}

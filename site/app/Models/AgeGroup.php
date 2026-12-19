<?php

namespace App\Models;

use App\Models\Concerns\IsTaxonomy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AgeGroup extends Model
{
    use HasFactory, IsTaxonomy;

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class);
    }

    public static function activityNoun(): string
    {
        return 'yaş grubunu';
    }

    public static function trashLabel(): string
    {
        return 'Yaş grubu';
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\IsTaxonomy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostCategory extends Model
{
    use IsTaxonomy;

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public static function activityNoun(): string
    {
        return 'blog kategorisini';
    }

    public static function trashLabel(): string
    {
        return 'Blog kategorisi';
    }
}

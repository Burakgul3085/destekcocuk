<?php

namespace App\Models;

use App\Models\Concerns\IsTaxonomy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostCategory extends Model
{
    use IsTaxonomy;

    /** Ayraç ve şerit renkleri: sıradaki yerine göre verilir ki yan yana iki kategori aynı renk olmasın; hepsinin üstünde koyu yazı okunur */
    private const TONES = ['#FF8F73', '#6CCAD6', '#BBA2EE', '#8ED39B', '#FFA3B8', '#FFD166'];

    public function tone(): string
    {
        return self::TONES[max(0, $this->sort - 1) % count(self::TONES)];
    }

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

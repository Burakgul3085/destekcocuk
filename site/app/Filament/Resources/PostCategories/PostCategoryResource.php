<?php

namespace App\Filament\Resources\PostCategories;

use App\Filament\Support\TaxonomyResource;
use App\Models\PostCategory;

class PostCategoryResource extends TaxonomyResource
{
    protected static ?string $model = PostCategory::class;

    /** Menüde ayrı yeri yok: Blog yazıları sayfasındaki "Kategoriler" düğmesiyle açılır */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'Blog kategorileri';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $slug = 'blog-kategorileri';

    protected static array $usedBy = ['posts', 'yazı'];

    protected static function path(): string
    {
        return '/blog/kategori/';
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePostCategories::route('/')];
    }
}

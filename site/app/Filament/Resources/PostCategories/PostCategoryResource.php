<?php

namespace App\Filament\Resources\PostCategories;

use App\Filament\Support\TaxonomyResource;
use App\Models\PostCategory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PostCategoryResource extends TaxonomyResource
{
    protected static ?string $model = PostCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'İçerik';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'Blog kategorileri';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Blog kategorileri';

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

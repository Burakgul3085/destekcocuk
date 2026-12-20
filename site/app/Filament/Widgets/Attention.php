<?php

namespace App\Filament\Widgets;

use App\Support\Health;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;

/** Panelin başında, yalnız ilgilenilmesi gereken bir şey varsa görünür */
class Attention extends Widget implements HasSchemas
{
    use InteractsWithSchemas;

    protected static ?int $sort = -10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.dikkat';

    public static function canView(): bool
    {
        return Health::problems(auth()->user()) !== [];
    }

    public function uyarilar(Schema $schema): Schema
    {
        return $schema->components(array_map(fn (array $p) => Callout::make($p[0])->description($p[1])->warning(), Health::problems(auth()->user())));
    }
}

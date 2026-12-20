<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Support\ManagePage;
use App\Models\MenuItem;
use Filament\Schemas\Components\Tabs\Tab;

class ManageMenuItems extends ManagePage
{
    protected static string $resource = MenuItemResource::class;

    public function getTabs(): array
    {
        return collect(MenuItem::PLACES)->map(fn ($name, $place) => Tab::make($name)->modifyQueryUsing(fn ($query) => $query->where('place', $place)))->all();
    }
}

<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\TrashPage;
use App\Filament\Resources\Media\MediaResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Media;
use App\Models\User;
use App\Support\Trash;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class Overview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return array_filter([
            Stat::make('Görsel', Media::count())->description('Görselleri aç')->url(MediaResource::getUrl()),
            Stat::make('Çöp kutusunda', Trash::items(auth()->user())->count())->description(Trash::DAYS.' gün sonra silinir')->url(TrashPage::getUrl()),
            Gate::allows('super') ? Stat::make('Etkin yönetici', User::where('is_active', true)->count())->description('Yöneticileri aç')->url(UserResource::getUrl()) : null,
        ]);
    }
}

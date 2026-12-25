<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPicker;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteInfo extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Görünüm';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Site bilgileri';

    protected static ?string $slug = 'site-bilgileri';

    protected static function keys(): array
    {
        return ['site.name', 'site.slogan', 'site.description', 'site.company', 'site.logo', 'site.favicon'];
    }

    protected static function activityName(): string
    {
        return 'site bilgilerini';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Kimlik')->columns(2)->schema([
                TextInput::make('site.name')->label('Site adı')->required()->maxLength(60)->columnSpanFull(),
                TextInput::make('site.slogan.tr')->label('Slogan (Türkçe)')->required()->maxLength(120),
                TextInput::make('site.slogan.en')->label('Slogan (İngilizce)')->maxLength(120)->helperText('Boşsa Türkçesi görünür.'),
                MediaPicker::make('site.logo')->label('Logo')->helperText('Boşsa ördekli geçici logo görünür.'),
                MediaPicker::make('site.favicon')->label('Sekme simgesi')->helperText('Tarayıcı sekmesindeki küçük resim. Kare olmalı.'),
            ]),
            Section::make('Yazılar')->columns(2)->schema([
                Textarea::make('site.description.tr')->label('Arama motoru açıklaması (Türkçe)')->rows(3)->maxLength(200)->helperText('Google sonuçlarında sitenin altında görünen cümle.'),
                Textarea::make('site.description.en')->label('Arama motoru açıklaması (İngilizce)')->rows(3)->maxLength(200),
                TextInput::make('site.company.tr')->label('Alt bilgi yazısı (Türkçe)')->maxLength(200),
                TextInput::make('site.company.en')->label('Alt bilgi yazısı (İngilizce)')->maxLength(200),
            ]),
        ]);
    }
}

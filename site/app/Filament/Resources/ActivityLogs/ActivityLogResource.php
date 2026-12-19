<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivityLogResource extends Resource
{
    public const EVENTS = [
        'created' => 'Ekleme', 'updated' => 'Değişiklik', 'deleted' => 'Silme', 'restored' => 'Geri yükleme', 'purged' => 'Kalıcı silme',
        'login' => 'Giriş', 'logout' => 'Çıkış', 'login_failed' => 'Başarısız giriş',
    ];

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'işlem';

    protected static ?string $pluralModelLabel = 'işlem günlüğü';

    protected static ?string $navigationLabel = 'İşlem günlüğü';

    protected static ?string $slug = 'islem-gunlugu';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Ne zaman')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('sentence')->label('Ne oldu')->searchable()->wrap()
                    ->description(fn (ActivityLog $record) => collect($record->changes)->map(fn ($c) => "{$c['alan']}: {$c['eski']} → {$c['yeni']}")->join(' · ') ?: null),
                TextColumn::make('event')->label('İşlem')->badge()->formatStateUsing(fn (string $state) => self::EVENTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'deleted', 'purged', 'login_failed' => 'danger',
                        'created', 'restored' => 'success',
                        'updated' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('ip')->label('Bağlantı adresi')->placeholder('Yok')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('user_id')->label('Kim')->options(fn () => User::withTrashed()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                SelectFilter::make('event')->label('İşlem')->options(self::EVENTS)->multiple(),
                Filter::make('date')->schema([
                    DatePicker::make('from')->label('Başlangıç')->native(false)->displayFormat('d.m.Y'),
                    DatePicker::make('until')->label('Bitiş')->native(false)->displayFormat('d.m.Y'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListActivityLogs::route('/')];
    }
}

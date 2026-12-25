<?php

namespace App\Filament\Resources\UiTexts;

use App\Models\UiText;
use App\Support\Texts;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class UiTextResource extends Resource
{
    protected static ?string $model = UiText::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 6;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'site yazısı';

    protected static ?string $pluralModelLabel = 'Düğme ve başlık yazıları';

    protected static ?string $navigationLabel = 'Düğme ve başlık yazıları';

    protected static ?string $slug = 'site-yazilari';

    public static function form(Schema $schema): Schema
    {
        $field = fn (string $locale, string $label) => Textarea::make($locale)->label($label)->rows(2)->autosize()->maxLength(1000)
            ->placeholder(fn (UiText $record) => Texts::definition($record->key)[$locale] ?? null)
            ->helperText('Boş bırakırsanız kutuda soluk görünen hazır yazı kullanılır.');

        return $schema->columns(1)->components([$field('tr', 'Türkçe'), $field('en', 'İngilizce')]);
    }

    public static function table(Table $table): Table
    {
        $definitions = collect(config('metinler'));
        // Arama görünen yazıda da çalışsın diye hazır yazılar içinden anahtar bulunur
        $search = fn (Builder $query, string $search) => $query->where(function (Builder $q) use ($search, $definitions) {
            $needle = Str::lower($search);
            $like = '%'.addcslashes($search, '%_\\').'%';
            $q->whereIn('key', $definitions->filter(fn ($d) => str_contains(Str::lower(implode(' ', $d)), $needle))->keys())
                ->orWhere('tr', 'like', $like)->orWhere('en', 'like', $like);
        });

        return $table
            ->columns([
                TextColumn::make('label')->label('Nerede')->state(fn (UiText $record) => Texts::definition($record->key)['label'] ?? $record->key)
                    ->description(fn (UiText $record) => Texts::definition($record->key)['group'] ?? null)->searchable(query: $search)->wrap(),
                TextColumn::make('tr_text')->label('Türkçe')->state(fn (UiText $record) => Texts::get($record->key, 'tr'))->wrap()->weight(fn (UiText $record) => $record->tr ? 'bold' : null),
                TextColumn::make('en_text')->label('İngilizce')->state(fn (UiText $record) => Texts::get($record->key, 'en'))->wrap()->weight(fn (UiText $record) => $record->en ? 'bold' : null),
            ])
            ->filters([
                SelectFilter::make('group')->label('Bölüm')->options($definitions->pluck('group', 'group')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereIn('key', $definitions->where('group', $data['value'])->keys()) : $query),
            ])
            ->defaultSort('key')
            ->recordActions([
                EditAction::make()->modalHeading(fn (UiText $record) => Texts::definition($record->key)['label'] ?? $record->key),
                Action::make('reset')->label('Hazır yazıya dön')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')->authorize('update')
                    ->visible(fn (UiText $record) => filled($record->tr) || filled($record->en))->requiresConfirmation()
                    ->action(fn (UiText $record) => $record->update(['tr' => null, 'en' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUiTexts::route('/')];
    }
}

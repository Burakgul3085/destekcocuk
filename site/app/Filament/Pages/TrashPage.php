<?php

namespace App\Filament\Pages;

use App\Support\Trash;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

class TrashPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.table-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrash;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Çöp kutusu';

    protected static ?string $slug = 'cop-kutusu';

    public function getSubheading(): string
    {
        return 'Silinenler '.Trash::DAYS.' gün burada bekler, sonra kendiliğinden silinir.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, int|string $page, int|string $recordsPerPage) {
                $items = Trash::items(auth()->user())->when(filled($search), fn ($all) => $all->filter(fn ($i) => str_contains(Str::lower($i['title']), Str::lower($search))));

                return new LengthAwarePaginator($items->forPage((int) $page, (int) $recordsPerPage), $items->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([25, 50])
            ->columns([
                TextColumn::make('title')->label('Ad')->weight('bold')->wrap(),
                TextColumn::make('type')->label('Tür')->badge()->color('gray'),
                TextColumn::make('deleted_at')->label('Silindiği zaman')->dateTime('d.m.Y H:i'),
                TextColumn::make('days_left')->label('Kalan süre')->formatStateUsing(fn (int $state) => $state > 0 ? "{$state} gün" : 'Bugün silinecek')->color(fn (int $state) => $state <= 3 ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('restore')->label('Geri yükle')->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->action(fn (array $record) => $this->onItem($record['key'], 'restore', 'Geri yüklendi')),
                Action::make('purge')->label('Kalıcı sil')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->visible(fn () => Gate::allows('super'))->requiresConfirmation()->modalDescription('Bu işlem geri alınamaz.')
                    ->action(fn (array $record) => $this->onItem($record['key'], 'forceDelete', 'Kalıcı olarak silindi')),
            ])
            ->headerActions([
                Action::make('empty')->label('Çöpü boşalt')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->visible(fn () => Gate::allows('super') && Trash::items(auth()->user())->isNotEmpty())
                    ->requiresConfirmation()->modalHeading('Çöp kutusu boşaltılsın mı?')->modalDescription('Çöp kutusundaki her şey kalıcı olarak silinir. Bu işlem geri alınamaz.')
                    ->action(function () {
                        Gate::authorize('super');
                        $keys = Trash::items(auth()->user())->keys();
                        $keys->each(fn (string $key) => Trash::find($key, auth()->user())?->forceDelete());
                        Notification::make()->success()->title("{$keys->count()} kayıt kalıcı olarak silindi")->send();
                    }),
            ])
            ->emptyStateHeading('Çöp kutusu boş')
            ->emptyStateIcon(Heroicon::OutlinedTrash);
    }

    /** @param 'restore'|'forceDelete' $ability */
    private function onItem(string $key, string $ability, string $done): void
    {
        $model = Trash::find($key, auth()->user());

        if (! $model) {
            Notification::make()->warning()->title('Bu kayıt artık çöp kutusunda değil')->send();

            return;
        }

        Gate::authorize($ability, $model);
        $model->{$ability}();
        Notification::make()->success()->title($done)->send();
    }
}

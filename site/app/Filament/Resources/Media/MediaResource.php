<?php

namespace App\Filament\Resources\Media;

use App\Models\Media;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use UnitEnum;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'görsel';

    protected static ?string $pluralModelLabel = 'görseller';

    protected static ?string $navigationLabel = 'Görseller';

    protected static ?string $slug = 'gorseller';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Ad')->required()->maxLength(200)->helperText('Yalnız panelde aramak için.'),
            TextInput::make('alt.tr')->label('Açıklama (Türkçe)')->maxLength(250)->helperText('Görme engelli ziyaretçilere okunur, arama motorları da kullanır.'),
            TextInput::make('alt.en')->label('Açıklama (İngilizce)')->maxLength(Translator::limit(250)),
            TextInput::make('credit')->label('Fotoğrafçı')->maxLength(200)->placeholder('Örnek: Ayşe Yılmaz, CC BY 4.0')->helperText('Fotoğrafın izni adının yazılmasını istiyorsa doldurun. Yazar, çizer ve çevirmen sayfasında biyografinin altında görünür.'),
            TextInput::make('credit_url')->label('Fotoğrafın kaynağı')->rule('url:http,https')->maxLength(500)->placeholder('https://')->helperText('Doldurursanız fotoğrafçının adı bu adrese bağlanır.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid(['default' => 2, 'md' => 3, 'xl' => 5])
            ->columns([
                Stack::make([
                    ImageColumn::make('preview')->state(fn (Media $record) => $record->url(480))->imageHeight(170)->extraImgAttributes(['style' => 'width:100%;object-fit:contain', 'loading' => 'lazy']),
                    TextColumn::make('name')->searchable()->weight('bold')->limit(28)->tooltip(fn (Media $record) => $record->name),
                    TextColumn::make('info')->state(fn (Media $record) => collect([$record->width ? "{$record->width} × {$record->height}" : null, Number::fileSize($record->size)])->filter()->join(' · '))->color('gray')->size('sm'),
                ])->space(2),
            ])
            ->filters([
                Filter::make('missing_alt')->label('Açıklaması eksik olanlar')
                    ->query(fn (Builder $query) => $query->whereRaw("COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(alt, '$.tr')), 'null'), '') = ''")),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([20, 40, 80])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('open')->label('Büyük aç')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn (Media $record) => $record->url(), shouldOpenInNewTab: true),
                    DeleteAction::make()->modalHeading(fn ($record) => '“'.$record->name.'” silinsin mi?')
                        ->modalDescription('Görsel çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.')
                        ->before(function (Media $record, DeleteAction $action) {
                            if ($usages = $record->usages()) {
                                Notification::make()->danger()->title('Bu görsel kullanılıyor, silinemez')->body('Kullanıldığı yer: '.implode(', ', $usages).'. Önce oradan değiştirin.')->send();
                                $action->halt();
                            }
                        }),
                ]),
            ])
            ->emptyStateHeading('Henüz görsel yok')
            ->emptyStateDescription('“Görsel yükle” düğmesiyle ilk görseli ekleyin.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMedia::route('/')];
    }
}

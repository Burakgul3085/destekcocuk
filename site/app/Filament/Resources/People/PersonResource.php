<?php

namespace App\Filament\Resources\People;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\SeoFields;
use App\Models\Person;
use App\Support\Translation\Pronouns;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PersonResource extends Resource
{
    private const ROLES = ['author' => 'Yazar', 'illustrator' => 'Çizer'];

    protected static ?string $model = Person::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'kişi';

    protected static ?string $pluralModelLabel = 'Yazarlar ve çizerler';

    protected static ?string $navigationLabel = 'Yazarlar ve çizerler';

    protected static ?string $slug = 'kisiler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Ad soyad')->required()->maxLength(160)->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->withoutTrashed())
                ->validationMessages(['unique' => 'Bu kişi zaten kayıtlı.']),
            MediaPicker::make('photo_id')->label('Fotoğraf')->helperText('Yüzün ortada olduğu bir fotoğraf seçin. Boşsa sevimli bir hayvan görünür.'),
            TextInput::make('quote.tr')->label('Kısa söz')->maxLength(90)->helperText('Evdeki penceresinin üstüne gelince çıkan cümle.'),
            TextInput::make('quote.en')->label('Kısa söz (İngilizce)')->maxLength(Translator::limit(90)),
            Textarea::make('bio.tr')->label('Biyografi')->rows(6)->maxLength(4000)->helperText('Paragraf arasında bir satır boşluk bırakın.'),
            Textarea::make('bio.en')->label('Biyografi (İngilizce)')->rows(4)->maxLength(Translator::limit(4000))->helperText(Translator::HINT),
            Select::make('pronoun')->label('İngilizcede nasıl anılsın?')->options(Pronouns::CHOICES)->placeholder('Seçilmedi')
                ->helperText('Türkçedeki “o”, İngilizcede he ya da she olur. Seçmezseniz içinde bu sözcükler geçen biyografi çevrilmez, İngilizcesini elle yazarsınız.'),
            Toggle::make('has_profile')->label('Sitede kendi sayfası olsun')->default(true)->helperText('Kapalıysa adına tıklanınca kitapları listelenir. Yayında kitabı olmayan kişi zaten görünmez.'),
            BookResource::slug('yazarlar-cizerler'),
            SeoFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $uses = fn (Person $r) => $r->books->unique('id')->count() + $r->translations_count;

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['books', 'photo'])->withCount('translations'))
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (Person $r) => $r->photo?->url(480))->circular()->imageSize(44)->extraImgAttributes(['loading' => 'lazy', 'alt' => '']),
                TextColumn::make('name')->label('Ad soyad')->weight('bold')->searchable()->sortable(),
                TextColumn::make('roles')->label('Görevi')->badge()->color('gray')->placeholder('Henüz kitabı yok')
                    ->state(fn (Person $r) => $r->books->pluck('pivot.role')->unique()->map(fn ($role) => self::ROLES[$role])->when($r->translations_count, fn ($c) => $c->push('Çevirmen'))->values()->all()),
                TextColumn::make('titles')->label('Kitapları')->state(fn (Person $r) => $r->books->unique('id')->pluck('title')->join(', '))->limit(80)->wrap(),
                ToggleColumn::make('has_profile')->label('Kendi sayfası'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalHeading(fn (Person $r) => "“{$r->name}” silinsin mi?")
                    ->modalDescription(fn (Person $r) => ($uses($r) ? 'Adı bağlı olduğu kitaplardan da kalkar. ' : '').'Çöp kutusuna taşınır, 30 gün içinde geri yüklenince kitaplardaki yeri de geri gelir.'),
            ])
            ->emptyStateHeading('Henüz kimse yok');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePeople::route('/')];
    }
}

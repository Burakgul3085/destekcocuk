<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Support\BodyBuilder;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\SeoFields;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'blog yazısı';

    protected static ?string $pluralModelLabel = 'Blog yazıları';

    protected static ?string $navigationLabel = 'Blog yazıları';

    protected static ?string $slug = 'blog';

    /** Kategoriler ekranındayken de menüde "Blog yazıları" seçili görünür */
    public static function getNavigationItemActiveRoutePattern(): array
    {
        return [parent::getNavigationItemActiveRoutePattern(), PostCategoryResource::getNavigationItemActiveRoutePattern()];
    }

    public static function form(Schema $schema): Schema
    {
        $categories = fn () => PostCategory::all()->mapWithKeys(fn ($c) => [$c->id => $c->activityTitle()])->all();

        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'xl' => 3])->schema([
                Grid::make(1)->columnSpan(['xl' => 2])->schema([
                    Section::make('Yazı')->columns(2)->schema([
                        TextInput::make('title.tr')->label('Başlık')->required()->maxLength(160), TextInput::make('title.en')->label('Başlık (İngilizce)')->maxLength(Translator::limit(160))->helperText(Translator::HINT),
                        Textarea::make('excerpt.tr')->label('Özet')->rows(2)->maxLength(300)->helperText('Listede ve Google’da görünür. Boşsa yazının ilk cümleleri alınır.'), Textarea::make('excerpt.en')->label('Özet (İngilizce)')->rows(2)->maxLength(Translator::limit(300)),
                    ]),
                    BodyBuilder::make(),
                ]),
                Section::make('Yayın')->columnSpan(1)->schema([
                    Toggle::make('is_published')->label('Yayınla')->helperText('Kapalıyken yalnız siz görürsünüz.'),
                    DateTimePicker::make('published_at')->label('Yayın zamanı')->seconds(false)->displayFormat('d.m.Y H:i')->helperText('Boşsa hemen yayınlanır. İleri bir tarih seçerseniz yazı o an kendiliğinden görünür.'),
                    Select::make('post_category_id')->label('Kategori')->options($categories)->placeholder('Seçilmedi')
                        ->createOptionForm([TextInput::make('name.tr')->label('Kategori adı')->required()->maxLength(80), TextInput::make('name.en')->label('İngilizce adı')->maxLength(Translator::limit(80))])
                        ->createOptionUsing(fn (array $data) => PostCategory::create($data)->getKey()),
                    MediaPicker::make('cover_id')->label('Kapak görseli')->helperText('Yatay görsel iyi durur, en az 1200 piksel genişlik.'),
                    TextInput::make('author')->label('Yazan')->maxLength(120)->helperText('Boşsa ad görünmez.'),
                    Toggle::make('comments_open')->label('Yoruma açık')->default(true),
                    BookResource::slug('blog'),
                ]),
            ]),
            SeoFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['cover', 'category'])->withCount('approvedComments'))
            ->columns([
                ImageColumn::make('cover')->label('')->state(fn (Post $r) => $r->cover?->url(480))->imageHeight(52)->extraImgAttributes(['loading' => 'lazy', 'alt' => '']),
                TextColumn::make('title')->label('Başlık')->state(fn (Post $r) => $r->activityTitle())->weight('bold')->wrap()->description(fn (Post $r) => $r->category?->activityTitle())
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('title', 'like', '%'.addcslashes(trim(json_encode($search, JSON_UNESCAPED_UNICODE), '"'), '%_\\').'%')),
                TextColumn::make('durum')->label('Durum')->badge()->state(fn (Post $r) => ! $r->is_published ? 'Taslak' : ($r->isLive() ? 'Yayında' : 'Zamanı bekleniyor'))->color(fn (string $state) => ['Taslak' => 'gray', 'Yayında' => 'success'][$state] ?? 'warning'),
                TextColumn::make('published_at')->label('Yayın zamanı')->dateTime('d.m.Y H:i')->sortable()->placeholder('Belirlenmedi'),
                TextColumn::make('approved_comments_count')->label('Yorum'),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Yayınla seçili'),
                SelectFilter::make('post_category_id')->label('Kategori')->options(fn () => PostCategory::all()->mapWithKeys(fn ($c) => [$c->id => $c->activityTitle()])->all()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make(), ActionGroup::make([self::openAction(), self::deleteAction()])])
            ->emptyStateHeading('Henüz yazı yok')->emptyStateDescription('İlk yazı yayınlanınca Blog bağlantısı menüde kendiliğinden görünür.');
    }

    public static function openAction(): Action
    {
        return Action::make('open')->label(fn (Post $record) => $record->isLive() ? 'Sitede gör' : 'Taslağı gör')->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn (Post $record) => $record->isLive() ? lroute('posts.show', $record->slug, 'tr') : $record->draftUrl(), shouldOpenInNewTab: true);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->modalHeading(fn (Post $r) => "“{$r->activityTitle()}” silinsin mi?")->modalDescription('Yazı çöp kutusuna taşınır, 30 gün içinde yorumlarıyla geri yüklenebilir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPosts::route('/'), 'create' => Pages\CreatePost::route('/ekle'), 'edit' => Pages\EditPost::route('/{record}')];
    }
}

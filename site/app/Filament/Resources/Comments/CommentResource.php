<?php

namespace App\Filament\Resources\Comments;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Mesajlar ve bülten';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'yorum';

    protected static ?string $pluralModelLabel = 'yorumlar';

    protected static ?string $navigationLabel = 'Yorumlar';

    protected static ?string $slug = 'yorumlar';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Comment::where('status', CommentStatus::Pending)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Onay bekleyen yorum';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Yazan')->required()->maxLength(40),
            Textarea::make('body')->label('Yorum')->required()->rows(8)->maxLength(1500),
        ]);
    }

    public static function table(Table $table): Table
    {
        $set = fn (CommentStatus $to) => fn (Comment $record) => $record->update(['status' => $to]);
        $all = fn (CommentStatus $to) => fn (Collection $records) => $records->each->update(['status' => $to]);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('commentable'))
            ->columns([
                TextColumn::make('body')->label('Yorum')->wrap()->limit(260)->searchable()->description(fn (Comment $r) => $r->name.', '.$r->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i'), position: 'above'),
                TextColumn::make('subject')->label('Nereye yazıldı')->wrap()->color('primary')
                    ->state(fn (Comment $r) => $r->commentable?->activityTitle())->placeholder('Silinmiş')
                    ->url(fn (Comment $r) => $r->commentable?->isLive() ? lroute($r->commentable instanceof Post ? 'posts.show' : 'books.show', $r->commentable->slug, 'tr').'#yorumlar' : null, shouldOpenInNewTab: true),
                TextColumn::make('status')->label('Durum')->badge(),
            ])
            ->filters([SelectFilter::make('commentable_type')->label('Nerede')->options(['kitap' => 'Kitaplarda', 'yazi' => 'Blogda'])])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('approve')->label('Onayla')->icon(Heroicon::OutlinedCheck)->color('success')->action($set(CommentStatus::Approved))->visible(fn (Comment $r) => $r->status !== CommentStatus::Approved)->successNotificationTitle('Yorum sitede görünüyor'),
                Action::make('reject')->label(fn (Comment $r) => $r->status === CommentStatus::Approved ? 'Siteden kaldır' : 'Reddet')->icon(Heroicon::OutlinedXMark)->color('gray')->action($set(CommentStatus::Rejected))->visible(fn (Comment $r) => $r->status !== CommentStatus::Rejected),
                ActionGroup::make([
                    EditAction::make()->modalHeading('Yorumu düzenle')->modalDescription('Yazım yanlışını düzeltmek ya da özel bilgiyi çıkarmak için.'),
                    DeleteAction::make()->modalHeading('Yorum silinsin mi?')->modalDescription('Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
                ]),
            ])
            ->groupedBulkActions([
                BulkAction::make('approveAll')->label('Onayla')->icon(Heroicon::OutlinedCheck)->action($all(CommentStatus::Approved))->deselectRecordsAfterCompletion(),
                BulkAction::make('rejectAll')->label('Reddet')->icon(Heroicon::OutlinedXMark)->action($all(CommentStatus::Rejected))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->modalDescription('Seçilen yorumlar çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Burada yorum yok');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageComments::route('/')];
    }
}

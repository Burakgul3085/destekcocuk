<?php

namespace App\Filament\Resources\Comments\Pages;

use App\Enums\CommentStatus;
use App\Filament\Resources\Comments\CommentResource;
use App\Models\Comment;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class ManageComments extends ManageRecords
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ayar')->label('Yorum ayarı')->color('gray')->icon(Heroicon::OutlinedCog6Tooth)->modalSubmitActionLabel('Kaydet')
                ->fillForm(fn () => ['books' => Settings::get('comments.books')])
                ->schema([Toggle::make('books')->label('Kitap sayfalarında yorum yazılabilsin')->helperText('Kapatınca form kalkar, onaylanmış yorumlar görünmeye devam eder. Blog yazılarında bu ayar her yazının kendi ekranındadır.')])
                ->action(function (array $data) {
                    Settings::save(['comments.books' => (bool) $data['books']], 'yorum ayarını');
                    Notification::make()->success()->title('Kaydedildi')->send();
                }),
        ];
    }

    /** Onaylanınca soldaki menüde duran sayı da yenilensin */
    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);
        $this->dispatch('refresh-sidebar');
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, CommentStatus $s) => Tab::make($label)->badge(fn () => Comment::where('status', $s)->count() ?: null)->badgeColor($s->getColor())->modifyQueryUsing(fn ($query) => $query->where('status', $s));

        return ['bekleyen' => $tab('Onay bekleyen', CommentStatus::Pending), 'sitede' => $tab('Sitede', CommentStatus::Approved), 'ret' => $tab('Reddedilen', CommentStatus::Rejected), 'hepsi' => Tab::make('Hepsi')];
    }
}

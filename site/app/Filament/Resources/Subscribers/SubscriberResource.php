<?php

namespace App\Filament\Resources\Subscribers;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\NewsletterController;
use App\Models\Subscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SubscriberResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Mesajlar ve bülten';

    /** Menüde ayrı yeri yok: "Bülten" ekranının ikinci sekmesi */
    protected static bool $shouldRegisterNavigation = false;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'üye';

    protected static ?string $pluralModelLabel = 'Bülten üyeleri';

    protected static ?string $navigationLabel = 'Bülten üyeleri';

    protected static ?string $slug = 'bulten-uyeleri';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('E-posta')->searchable()->copyable()->weight('bold'),
                TextColumn::make('status')->label('Durum')->badge(),
                TextColumn::make('locale')->label('Dil')->formatStateUsing(fn (string $state) => $state === 'en' ? 'İngilizce' : 'Türkçe'),
                TextColumn::make('source')->label('Nereden')->formatStateUsing(fn (string $state) => $state === 'panel' ? 'Panelden davet' : 'Siteden'),
                TextColumn::make('confirmed_at')->label('Onayladı')->dateTime('d.m.Y H:i')->placeholder('Henüz onaylamadı')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->recordActions([
                ActionGroup::make([
                    Action::make('davet')->label('Onay e-postasını yeniden gönder')->icon(Heroicon::OutlinedEnvelope)->visible(fn (Subscriber $r) => $r->status === SubscriberStatus::Waiting)
                        ->action(fn (Subscriber $r) => NewsletterController::invite($r->email, $r->locale, $r->source, $r->consent)
                            ? Notification::make()->success()->title('Gönderildi')->send()
                            : Notification::make()->warning()->title('Gönderilmedi')->body('Aynı adrese on dakikada bir, günde en çok üç kez onay e-postası gider.')->send()),
                    Action::make('cikar')->label('Bültenden çıkar')->icon(Heroicon::OutlinedNoSymbol)->visible(fn (Subscriber $r) => $r->status === SubscriberStatus::Active)->requiresConfirmation()
                        ->modalDescription('Bu kişiye artık bülten gitmez. Kendisi yeniden üye olabilir.')->action(fn (Subscriber $r) => $r->update(['status' => SubscriberStatus::Left, 'left_at' => now()])),
                    DeleteAction::make()->modalHeading('Üye silinsin mi?')->modalDescription('Çöp kutusuna taşınır, 30 gün sonra bütün bilgisi silinir.'),
                ]),
            ])
            ->groupedBulkActions([DeleteBulkAction::make()])
            ->emptyStateHeading('Burada üye yok')->emptyStateIcon(self::$navigationIcon);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSubscribers::route('/')];
    }
}

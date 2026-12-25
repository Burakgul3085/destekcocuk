<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Support\OwnPassword;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListActivityLogs extends ListRecords
{
    private const AGES = ['365' => '1 yıldan eski olanlar', '180' => '6 aydan eski olanlar', '90' => '3 aydan eski olanlar', '30' => '1 aydan eski olanlar', 'hepsi' => 'Bütün kayıtlar'];

    protected static string $resource = ActivityLogResource::class;

    protected ?string $subheading = 'Panelde kim, ne zaman, neyi ekledi, değiştirdi ya da sildi. Bir satıra dokununca ayrıntısı açılır.';

    public function getTabs(): array
    {
        $only = fn (string $label, Heroicon $icon, array $events) => Tab::make($label)->icon($icon)->modifyQueryUsing(fn (Builder $query) => $query->whereIn('event', $events));

        return [
            'hepsi' => Tab::make('Hepsi'),
            'degisen' => $only('Değiştirilenler', Heroicon::OutlinedPencilSquare, ['updated']),
            'eklenen' => $only('Eklenenler', Heroicon::OutlinedPlusCircle, ['created', 'restored']),
            'silinen' => $only('Silinenler', Heroicon::OutlinedTrash, ['deleted', 'purged', ActivityLog::CLEARED]),
            'giris' => $only('Girişler', Heroicon::OutlinedKey, ['login', 'logout', 'login_failed']),
        ];
    }

    /** Özetteki kişiye dokununca yalnız onun işlemleri görünür; yeniden dokununca herkes */
    public function choosePerson(string $who): void
    {
        $now = (string) ($this->tableFilters['kim']['value'] ?? '');
        $this->tableFilters['kim']['value'] = $now === $who ? null : $who;
        $this->updatedTableFilters();
    }

    protected function getHeaderActions(): array
    {
        $old = fn (?string $age) => ActivityLog::query()->where('event', '!=', ActivityLog::CLEARED)->when($age !== 'hepsi', fn ($q) => $q->where('created_at', '<', now()->subDays(max(30, (int) $age))));

        return [
            Action::make('temizle')->label('Günlüğü temizle')->icon(Heroicon::OutlinedTrash)->color('gray')->authorize('deleteAny', ActivityLog::class)
                ->modalHeading('Eski kayıtları sil')->modalDescription('Kayıtlar kalıcı olarak silinir ve geri getirilemez. Kitaplara, yazılara ve ayarlara bir şey olmaz. Kimin kaç kayıt sildiği günlükte görünür.')
                ->schema([
                    Select::make('yas')->label('Hangileri silinsin?')->options(self::AGES)->default('365')->selectablePlaceholder(false)->required()->live(),
                    Text::make(fn (Get $get) => ($n = $old((string) $get('yas'))->count()) ? "{$n} kayıt silinecek." : 'Bu seçime uyan kayıt yok.')->weight('bold')->color('danger'),
                    OwnPassword::field(),
                ])
                ->modalSubmitActionLabel('Kalıcı olarak sil')->modalSubmitAction(fn (Action $action) => $action->color('danger'))
                ->action(fn (array $data) => ActivityLogResource::cleared(ActivityLog::clear($old((string) $data['yas'])->pluck('id')))),
        ];
    }
}

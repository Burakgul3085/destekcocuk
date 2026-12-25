<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Enums\SubscriberStatus;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\SharesScreen;
use App\Http\Controllers\NewsletterController;
use App\Models\Subscriber;
use App\Support\Activity;
use App\Support\Postman;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListSubscribers extends ListRecords
{
    use SharesScreen;

    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('indir')->label('Excel listesi indir')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->action(fn () => $this->export()),
            Action::make('ekle')->label('Üye davet et')->icon(Heroicon::OutlinedPlus)->modalSubmitActionLabel('Davet gönder')
                ->modalDescription('Kişiye bir onay e-postası gider. Kendisi onaylamadan bülten almaz; yasa açık izin istiyor.')
                ->schema([
                    TextInput::make('email')->label('E-posta')->email()->required()->maxLength(190),
                    Select::make('locale')->label('Bülten dili')->options(['tr' => 'Türkçe', 'en' => 'İngilizce'])->default('tr')->required()->selectablePlaceholder(false),
                ])
                ->action(function (array $data) {
                    if (! Postman::ready(Postman::NEWS)) {
                        Notification::make()->danger()->title('Davet gönderilemedi')->body('Bülten gönderim hesabı girilmemiş. Süper yönetici “E-posta ayarları” ekranından girebilir.')->persistent()->send();

                        return;
                    }
                    NewsletterController::invite(Subscriber::normal($data['email']), $data['locale'], 'panel', null)
                        ? Notification::make()->success()->title('Davet gönderildi')->body('Kişi onaylayınca üyeler arasına girer.')->send()
                        : Notification::make()->warning()->title('Davet gönderilmedi')->body('Bu adres zaten üye ya da az önce davet edildi.')->send();
                }),
        ];
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, SubscriberStatus $s) => Tab::make($label)->badge(fn () => Subscriber::where('status', $s)->count() ?: null)->badgeColor($s->getColor())->modifyQueryUsing(fn ($query) => $query->where('status', $s));

        return ['uye' => $tab('Onaylı', SubscriberStatus::Active), 'bekliyor' => $tab('Onay bekleyen', SubscriberStatus::Waiting), 'cikti' => $tab('Çıkanlar', SubscriberStatus::Left), 'hepsi' => Tab::make('Hepsi')];
    }

    /** Noktalı virgüllü CSV: Türkçe Excel çift tıklayınca sütunlara ayırır */
    private function export(): StreamedResponse
    {
        Activity::write('updated', 'bülten üyeleri listesini indirdi');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $row = fn (array $cells) => fputcsv($out, array_map(fn ($c) => preg_match('/^[=+\-@\t]/', (string) $c) ? "'{$c}" : $c, $cells), ';', escape: '');
            $row(['E-posta', 'Durum', 'Dil', 'İzin istendi', 'Onayladı', 'Çıktı', 'İzin cümlesi']);
            Subscriber::query()->lazyById(500)->each(fn (Subscriber $s) => $row([$s->email, $s->status->getLabel(), $s->locale === 'en' ? 'İngilizce' : 'Türkçe', ...array_map(fn ($d) => $s->{$d}?->format('d.m.Y H:i'), ['asked_at', 'confirmed_at', 'left_at']), $s->consent]));
            fclose($out);
        }, 'bulten-uyeleri-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

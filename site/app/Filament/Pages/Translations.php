<?php

namespace App\Filament\Pages;

use App\Enums\TranslationStatus;
use App\Models\TranslationState;
use App\Support\Health;
use App\Support\Settings;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** İngilizcesi eksik, eski ya da çevrilememiş içerik */
class Translations extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.table-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Çeviriler';

    protected static ?string $slug = 'ceviriler';

    public const ATTENTION = [TranslationStatus::Review, TranslationStatus::Missing, TranslationStatus::Failed];

    public static function getNavigationBadge(): ?string
    {
        return (string) (TranslationState::whereIn('status', self::ATTENTION)->count() ?: '') ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'İngilizcesine bakılacak içerik';
    }

    public function getSubheading(): string
    {
        return match (true) {
            ! Translator::enabled() => 'Otomatik çeviri kapalı. İngilizceler elle yazılıyor.',
            Translator::problem() !== null => Translator::problem().' İngilizceleri elle yazabilirsiniz, Türkçe içerik etkilenmez.',
            ! Health::schedulerRuns() => 'Sunucudaki zamanlayıcı şu an çalışmıyor; yeni yazılar sırada bekliyor.',
            default => 'Türkçesini kaydettiğiniz içerik birkaç dakika içinde kendiliğinden İngilizceye çevrilir. Elle yazdığınız İngilizcenin üzerine yazılmaz.',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retry')->label('Hepsini tekrar dene')->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn () => Translator::enabled() && TranslationState::whereIn('status', [TranslationStatus::Failed, TranslationStatus::Missing])->exists())
                ->action(fn () => $this->told(Translator::retry())),
            Action::make('settings')->label('Ayarlar ve sözlük')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')->modalHeading('Çeviri ayarları')->modalSubmitActionLabel('Kaydet')
                ->fillForm(fn () => ['on' => Settings::get('translation.on'), 'words' => Settings::get('translation.words')])
                ->schema([
                    Toggle::make('on')->label('Otomatik çeviri açık')->helperText('Kapatınca var olan İngilizceler yerinde kalır, yeni yazılar çevrilmez.'),
                    Repeater::make('words')->label('Çeviri sözlüğü')->helperText('Bu sözcükler hep yazdığınız gibi çevrilir. Kitap, kişi, seri ve set adlarını eklemeniz gerekmez, onlar zaten korunur. Yeni sözcük, bundan sonraki çevirilerde kullanılır.')
                        ->addActionLabel('Sözcük ekle')->defaultItems(0)->maxItems(300)->columns(2)->reorderable(false)->schema([
                            TextInput::make('tr')->label('Türkçesi')->required()->maxLength(80)->placeholder('Örnek: Koca Yak'),
                            TextInput::make('en')->label('İngilizcesi')->maxLength(80)->placeholder('Boşsa çevrilmez, aynen yazılır'),
                        ]),
                ])
                ->action(function (array $data) {
                    Settings::save(['translation.on' => (bool) $data['on'], 'translation.words' => array_values($data['words'] ?? [])], 'çeviri ayarlarını');
                    Translator::sync();
                    Notification::make()->success()->title('Kaydedildi')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $alive = fn (TranslationState $r) => $r->record() !== null;

        return $table
            ->query(TranslationState::query())
            ->columns([
                TextColumn::make('record_id')->label('İçerik')->weight('bold')->wrap()->state(fn (TranslationState $r) => $r->record()?->activityTitle() ?? 'Çöp kutusunda')->url(fn (TranslationState $r) => self::link($r)),
                TextColumn::make('type')->label('Tür')->formatStateUsing(fn (string $state) => Translator::TYPES[$state][1] ?? $state),
                TextColumn::make('status')->label('Durum')->badge(),
                TextColumn::make('note')->label('Ne yapmalı?')->wrap()->state(fn (TranslationState $r) => match ($r->status) {
                    TranslationStatus::Waiting => 'Bir şey yapmanız gerekmiyor.',
                    TranslationStatus::Review => $r->note.' İngilizcesini düzeltin ya da “İngilizcesi doğru” deyin.',
                    default => $r->note,
                })->placeholder('Her şey yolunda'),
                TextColumn::make('updated_at')->label('Son değişiklik')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Durum')->multiple()->options(TranslationStatus::class)->default(array_map(fn ($s) => $s->value, [...self::ATTENTION, TranslationStatus::Waiting])),
                SelectFilter::make('type')->label('Tür')->options(array_map(fn ($t) => $t[1], Translator::TYPES)),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                Action::make('open')->label('Aç')->icon(Heroicon::OutlinedPencilSquare)->url(fn (TranslationState $r) => self::link($r))->visible($alive),
                ActionGroup::make([
                    Action::make('approve')->label('İngilizcesi doğru')->icon(Heroicon::OutlinedCheck)->visible(fn (TranslationState $r) => $r->status === TranslationStatus::Review && $alive($r))
                        ->action(function (TranslationState $record) {
                            Translator::approve($record);
                            Notification::make()->success()->title('Tamam, uyarı kaldırıldı')->send();
                        }),
                    Action::make('again')->label('Tekrar dene')->icon(Heroicon::OutlinedArrowPath)->visible(fn (TranslationState $r) => Translator::enabled() && $alive($r) && ($r->retry_at || in_array($r->status, [TranslationStatus::Failed, TranslationStatus::Missing], true)))
                        ->action(fn (TranslationState $record) => $this->told(Translator::retry($record))),
                    Action::make('redo')->label('Baştan çevir')->icon(Heroicon::OutlinedLanguage)->color('danger')->visible(fn (TranslationState $r) => Translator::enabled() && $alive($r) && (bool) $r->record()?->translatesItself())
                        ->requiresConfirmation()->modalHeading('İngilizcesi baştan hazırlansın mı?')->modalDescription('Bu içeriğin İngilizcesi, elle yazdıklarınız da içinde olmak üzere, programın çevirisiyle değişir. Kitap, kişi ve seri adlarına dokunulmaz.')
                        ->action(function (TranslationState $record) {
                            Translator::redo($record);
                            $this->told(1);
                        }),
                ]),
            ])
            ->emptyStateHeading('İngilizcesi eksik içerik yok')
            ->emptyStateDescription('Hazır çevirileri görmek için süzgeçteki durumları kaldırın.')
            ->emptyStateIcon(Heroicon::OutlinedLanguage);
    }

    private function told(int $count): void
    {
        $count
            ? Notification::make()->success()->title('Sıraya alındı')->body('Birkaç dakika içinde çevrilir.')->send()
            : Notification::make()->warning()->title('Yeniden denenecek bir şey yok')->body('Bu içerikte otomatik çeviri kapalı. İngilizcesini elle yazın.')->send();
    }

    /** Kaydın düzenleme sayfası; pencerede düzenlenen türlerde listesi */
    private static function link(TranslationState $state): ?string
    {
        $record = $state->record();
        $resource = $record ? Filament::getModelResource($record) : null;

        return match (true) {
            ! $resource => null,
            $resource::hasPage('edit') => $resource::getUrl('edit', ['record' => $record]),
            default => $resource::getUrl(),
        };
    }
}

<?php

namespace App\Filament\Resources\Submissions\Pages;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Jobs\SendFormMail;
use App\Mail\SiteMail;
use App\Models\FormSubmission;
use App\Support\Activity;
use App\Support\Postman;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

class ViewSubmission extends ViewRecord
{
    protected static string $resource = SubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->getRecord()->status === SubmissionStatus::Fresh) {
            $this->getRecord()->fill(['status' => SubmissionStatus::Read])->saveQuietly();
        }
    }

    public function getTitle(): string
    {
        return $this->getRecord()->sender ?: 'Başvuru';
    }

    public function getSubheading(): string
    {
        $s = $this->getRecord();

        return "{$s->form_name}, {$s->created_at->format('d.m.Y H:i')}".($s->locale === 'en' ? ', İngilizce sayfadan' : '');
    }

    public function infolist(Schema $schema): Schema
    {
        $s = $this->getRecord();
        $multi = fn (string $text) => new HtmlString(nl2br(e($text)));
        $states = ['bekliyor' => 'sırada', 'gitti' => 'gönderildi', 'hata' => 'gönderilemedi'];
        $mails = collect(['Yayınevine bildirim' => $s->notice_state, 'Otomatik cevap' => $s->reply_state])->filter()->map(fn ($state, $name) => "{$name}: ".($states[$state] ?? $state))->join(' · ');

        return $schema->columns(1)->components([
            Callout::make('Bu başvurunun e-postası gönderilemedi')->danger()->description($s->mail_error)->visible(in_array('hata', [$s->notice_state, $s->reply_state], true)),
            Section::make('Cevaplar')->schema(collect($s->answers)->map(fn (array $a, int $i) => isset($a['file'])
                ? TextEntry::make("a{$i}")->label($a['label'])->state($a['value'].' ('.Number::fileSize($a['size'] ?? 0).', indir)')->icon(Heroicon::OutlinedArrowDownTray)->url(route('filament.admin.basvuru-dosyasi', [$s->id, $a['id']]))
                    ->helperText('Tanımadığınız kişilerden gelen dosyaları açarken dikkatli olun.')
                : TextEntry::make("a{$i}")->label($a['label'])->state($multi($a['value']))->copyable(in_array($a['type'], ['eposta', 'telefon'], true))->copyableState($a['value'])
                    ->url(['eposta' => 'mailto:'.$a['value'], 'telefon' => 'tel:'.preg_replace('/[^\d+]/', '', $a['value'])][$a['type']] ?? null))->all()),
            ...collect($s->replies)->map(fn (array $r, int $i) => Section::make("{$r['by']} cevapladı, {$r['at']}")->schema([
                TextEntry::make("r{$i}")->label($r['subject'])->state($multi($r['body'])),
            ]))->all(),
            Section::make('Yayınevi notu')->description('Yalnız panelde görünür.')->headerActions([
                Action::make('not')->label('Notu düzenle')->icon(Heroicon::OutlinedPencil)->color('gray')->fillForm(fn () => ['note' => $s->note])->schema([Textarea::make('note')->label('Not')->rows(5)->maxLength(3000)])
                    ->action(fn (array $data) => $this->getRecord()->fill(['note' => $data['note']])->saveQuietly()),
            ])->schema([TextEntry::make('note')->hiddenLabel()->state($s->note ? $multi($s->note) : null)->placeholder('Not yok')]),
            ...($mails ? [TextEntry::make('mails')->label('E-postalar')->state($mails)] : []),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $s = $this->getRecord();
        $status = fn (SubmissionStatus $to, string $label, Heroicon $icon) => Action::make($to->value)->label($label)->icon($icon)->visible(fn (FormSubmission $record) => $record->status !== $to)->action(fn (FormSubmission $record) => $record->update(['status' => $to]));

        return [
            Action::make('cevapla')->label('Cevapla')->icon(Heroicon::OutlinedArrowUturnLeft)->visible(filled($s->email))->modalHeading("{$s->email} adresine cevap")->modalSubmitActionLabel('Gönder')
                ->modalDescription(Postman::pretending(Postman::NOTICE) ? 'Bu bilgisayarda e-posta gerçekten gönderilmiyor, yalnız kayıt dosyasına yazılıyor.' : null)
                ->schema([
                    TextInput::make('subject')->label('Konu')->required()->maxLength(160)->default("{$s->form_name} hakkında"),
                    Textarea::make('body')->label('Cevabınız')->required()->rows(10)->maxLength(8000)->default(($s->locale === 'en' ? 'Hello' : 'Merhaba').($s->sender && $s->sender !== $s->email ? " {$s->sender}" : '').",\n\n"),
                ])
                ->action(fn (array $data, Action $action) => $this->answer($data['subject'], $data['body'], $action)),
            Action::make('yeniden')->label('E-postaları yeniden gönder')->icon(Heroicon::OutlinedArrowPath)->color('warning')->visible(fn (FormSubmission $record) => in_array('hata', [$record->notice_state, $record->reply_state], true))
                ->action(function (FormSubmission $record) {
                    foreach (['notice', 'reply'] as $what) {
                        if ($record->{"{$what}_state"} === 'hata') {
                            $record->fill(["{$what}_state" => 'bekliyor', 'mail_error' => null])->saveQuietly();
                            SendFormMail::dispatch($record->id, $what);
                        }
                    }
                    $failed = in_array('hata', $record->fresh()->only(['notice_state', 'reply_state']), true);
                    $failed ? Notification::make()->danger()->title('Yine gönderilemedi')->body($record->fresh()->mail_error)->send() : Notification::make()->success()->title('Gönderim başladı')->send();
                    $this->redirect(SubmissionResource::getUrl('view', ['record' => $record]));
                }),
            ActionGroup::make([
                $status(SubmissionStatus::Answered, 'Cevaplandı say', Heroicon::OutlinedCheckCircle), $status(SubmissionStatus::Fresh, 'Okunmadı say', Heroicon::OutlinedEnvelope), $status(SubmissionStatus::Spam, 'İstenmeyen say', Heroicon::OutlinedNoSymbol),
                SubmissionResource::deleteAction(),
            ]),
        ];
    }

    private function answer(string $subject, string $body, Action $action): void
    {
        $s = $this->getRecord();
        $asked = collect($s->answers)->firstWhere('type', 'uzun')['value'] ?? null;

        try {
            Postman::send(Postman::NOTICE, $s->email, new SiteMail($subject, [
                ['yazi', $body], ...($asked ? [['kucuk', ($s->locale === 'en' ? 'Your message:' : 'Sizin yazdığınız:')."\n".Str::limit($asked, 1500)]] : []),
            ], $s->locale, answerTo: $s->form?->notify[0] ?? null, automatic: false));
        } catch (Throwable $e) {
            report($e);
            Notification::make()->danger()->title('Cevap gönderilemedi')->body(Postman::explain($e).' Yazdıklarınız duruyor, yeniden deneyebilirsiniz.')->persistent()->send();
            $action->halt();
        }

        $s->fill(['status' => SubmissionStatus::Answered, 'replies' => [...($s->replies ?? []), ['at' => now()->format('d.m.Y H:i'), 'by' => auth()->user()->name, 'subject' => $subject, 'body' => $body]]])->saveQuietly();
        Activity::write('updated', "“{$s->activityTitle()}” başvurusuna e-postayla cevap yazdı", $s);
        Notification::make()->success()->title(Postman::pretending(Postman::NOTICE) ? 'Cevap kaydedildi, gerçek e-posta gönderilmedi' : 'Cevabınız gönderildi')->send();
        $this->redirect(SubmissionResource::getUrl('view', ['record' => $s]));
    }
}

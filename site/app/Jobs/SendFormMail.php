<?php

namespace App\Jobs;

use App\Mail\SiteMail;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Support\Postman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/** Başvurunun e-postaları: yayınevine bildirim (notice), gönderene otomatik cevap (reply). Gidemezse birkaç kez yeniden dener. */
class SendFormMail implements ShouldQueue
{
    use Queueable;

    private const WAITS = [60, 300, 1800, 7200];

    public int $tries = 5;

    public function __construct(public int $submission, public string $what) {}

    public function handle(): void
    {
        $s = FormSubmission::with('form')->find($this->submission);
        if (! $s?->form || $s->{"{$this->what}_state"} === 'gitti') {
            return;
        }

        try {
            $this->what === 'notice' ? $this->notice($s, $s->form) : Postman::send(Postman::NOTICE, (string) $s->email, self::autoReply($s->form, $s->locale, $s->sender, $s->form->notify[0] ?? null));
            $this->note($s, 'gitti', null);
        } catch (Throwable $e) {
            report($e);
            $again = Postman::ready(Postman::NOTICE) && $this->job && $this->job->getConnectionName() !== 'sync' && $this->attempts() < $this->tries;
            $this->note($s, $again ? 'bekliyor' : 'hata', Postman::explain($e));
            if ($again) {
                $this->release(self::WAITS[$this->attempts() - 1] ?? 7200);
            }
        }
    }

    private function note(FormSubmission $s, string $state, ?string $error): void
    {
        FormSubmission::withTrashed()->whereKey($s->getKey())->toBase()->update(["{$this->what}_state" => $state] + ($error ? ['mail_error' => Str::limit($error, 480)] : []));
    }

    private function notice(FormSubmission $s, Form $form): void
    {
        $rows = collect($s->answers)->map(fn ($a) => [$a['label'], $a['value'].(isset($a['file']) ? ' (panelden indirin)' : '')])->all();

        // Bir adrese gidemezse ötekilere yine gitsin
        $error = null;
        foreach ($form->notify ?? [] as $address) {
            try {
                Postman::send(Postman::NOTICE, $address, new SiteMail($form->name.($s->sender ? ": {$s->sender}" : ''), [
                    ['baslik', $form->name], ['tablo', $rows], ['dugme', 'Panelde aç', route('filament.admin.resources.gelen-kutusu.view', $s)],
                    ...($s->email ? [['kucuk', 'Bu e-postayı yanıtlarsanız cevabınız doğrudan gönderene gider.']] : []),
                ], answerTo: $s->email));
            } catch (Throwable $e) {
                $error = $e;
            }
        }
        if ($error) {
            throw $error;
        }
    }

    /** Panelde "deneme gönder" de bunu kullanır */
    public static function autoReply(Form $form, string $locale, ?string $name, ?string $answerTo = null): SiteMail
    {
        // Ad, ziyaretçinin yazdığıdır: yalnız harfler kalır ki otomatik cevap reklam taşımakta kullanılamasın
        $name = Str::limit(trim(preg_replace('/\s+/u', ' ', preg_replace("/[^\\p{L}\\s'’]+/u", ' ', (string) $name))), 40, '');
        $fill = fn (string $text) => trim(preg_replace('/[ \t]+(?=[,.!?\n]|$)/u', '', str_replace('{ad}', $name, $text)));

        return new SiteMail(
            $fill($form->localized('reply_subject', $locale)) ?: $form->name,
            [['yazi', $fill($form->localized('reply_body', $locale))], ['kucuk', t('posta.otomatik')]],
            $locale, answerTo: $answerTo,
        );
    }
}

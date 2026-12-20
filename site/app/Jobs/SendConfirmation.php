<?php

namespace App\Jobs;

use App\Enums\SubscriberStatus;
use App\Mail\SiteMail;
use App\Models\Subscriber;
use App\Support\Postman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Bülten üyeliğini onaylatan e-posta */
class SendConfirmation implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $subscriber) {}

    public function handle(): void
    {
        $s = Subscriber::find($this->subscriber);
        if ($s?->status !== SubscriberStatus::Waiting) {
            return;
        }
        $old = app()->getLocale();
        app()->setLocale($s->locale);

        try {
            Postman::send(Postman::NEWS, $s->email, new SiteMail(t('posta.onay_konu'), [
                ['baslik', t('posta.onay_konu')], ['yazi', t('posta.onay_metin')], ['dugme', t('posta.onay_dugme'), lroute('newsletter.confirm', $s->token)], ['kucuk', t('posta.onay_not')],
            ], $s->locale));
        } catch (Throwable $e) {
            report($e);
            if ($this->job && $this->job->getConnectionName() !== 'sync' && $this->attempts() < $this->tries) {
                $this->release([60, 600, 3600][$this->attempts() - 1] ?? 3600);
            } else {
                // Kişi formu yeniden doldurunca on dakika beklemesin
                Subscriber::whereKey($s->getKey())->toBase()->update(['asked_at' => now()->subHour()]);
            }
        } finally {
            app()->setLocale($old);
        }
    }
}

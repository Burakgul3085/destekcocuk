<?php

namespace App\Support;

use App\Enums\NewsletterStatus;
use App\Enums\SubscriberStatus;
use App\Mail\SiteMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Bülten gönderimi. Dakikada bir çalışan zamanlayıcı (bulten:gonder) sıradaki üyelere azar azar yollar;
 * site yeniden başlasa da kaldığı yerden sürer ve kimseye iki kez gitmez.
 */
class Mailing
{
    private const TRIES = 4;

    /** Ziyaretçi üye olabilir mi? E-posta hesabı yoksa onay e-postası gidemez, form da görünmez. */
    public static function open(): bool
    {
        return Settings::get('newsletter.open') && Postman::ready(Postman::NEWS);
    }

    /** @return Builder<Subscriber> */
    public static function audience(Newsletter $n): Builder
    {
        return Subscriber::query()->where('status', SubscriberStatus::Active)->when($n->audience !== 'hepsi', fn ($q) => $q->where('locale', $n->audience));
    }

    public static function start(Newsletter $n): int
    {
        $fail = fn (string $why) => throw ValidationException::withMessages(['bulten' => $why]);
        Postman::ready(Postman::NEWS) ?: $fail('Bülten gönderim hesabı girilmemiş. Süper yönetici “E-posta ayarları”ndan girebilir.');
        Blocks::present($n->body)->isNotEmpty() ?: $fail('Bültenin içi boş. Önce içerik ekleyin.');

        $count = DB::transaction(function () use ($n, $fail) {
            $fresh = Newsletter::lockForUpdate()->findOrFail($n->getKey());
            $fresh->status === NewsletterStatus::Draft ?: $fail('Bu bülten zaten gönderilmiş.');

            $ids = self::audience($fresh)->pluck('id');
            $ids->isNotEmpty() ?: $fail('Bu seçime uyan onaylı üye yok.');
            foreach ($ids->chunk(1000) as $chunk) {
                NewsletterDelivery::insert($chunk->map(fn ($id) => ['newsletter_id' => $fresh->getKey(), 'subscriber_id' => $id])->all());
            }
            $fresh->forceFill(['status' => NewsletterStatus::Sending, 'started_at' => now(), 'problem' => null])->save();

            return $ids->count();
        });

        $n->refresh();
        Activity::write('updated', "“{$n->activityTitle()}” bültenini {$count} üyeye göndermeye başladı", $n);

        return $count;
    }

    /** Durdurulan bülten kaldığı yerden sürer */
    public static function pause(Newsletter $n, bool $pause): void
    {
        $n->forceFill(['status' => $pause ? NewsletterStatus::Paused : NewsletterStatus::Sending] + ($pause ? [] : ['problem' => null]))->save();
        Activity::write('updated', "“{$n->activityTitle()}” bülteninin gönderimini ".($pause ? 'durdurdu' : 'sürdürdü'), $n);
    }

    /** Sıradaki üyelere gönderir @return int giden e-posta sayısı */
    public static function run(int $seconds = 45): int
    {
        $lock = Cache::lock('bulten-gonderimi', 300);
        if (! $lock->get()) {
            return 0;
        }

        try {
            // Önceki çalışma yarıda kesildiyse o e-postanın gidip gitmediği bilinmez; iki kez gitmesin diye yeniden denenmez
            NewsletterDelivery::where('status', 'gidiyor')->update(['status' => 'hata', 'error' => 'Gönderim yarıda kesildi.']);
            $n = Newsletter::where('status', NewsletterStatus::Sending)->oldest('started_at')->oldest('id')->first();

            return $n ? self::batch($n, $seconds) : 0;
        } finally {
            $lock->release();
        }
    }

    private static function batch(Newsletter $n, int $seconds): int
    {
        $perHour = Postman::account(Postman::NEWS)?->per_hour ?: 2000;
        $left = $perHour - NewsletterDelivery::where('sent_at', '>', now()->subHour())->count();
        $rows = NewsletterDelivery::with('subscriber')->where('newsletter_id', $n->id)->where('status', 'sirada')
            ->orderBy('attempts')->orderBy('id')->limit(max(0, min($left, (int) ceil($perHour / 30))))->get();
        [$sent, $failedInRow, $until] = [0, 0, now()->addSeconds($seconds)];

        foreach ($rows as $row) {
            if (now()->gte($until) || Newsletter::whereKey($n->id)->value('status') !== NewsletterStatus::Sending) {
                break;
            }
            if ($row->subscriber?->status !== SubscriberStatus::Active || $row->subscriber->trashed()) {
                $row->update(['status' => 'atlandi', 'error' => 'Üyelikten çıkmış.']);

                continue;
            }

            $row->update(['status' => 'gidiyor', 'attempts' => $row->attempts + 1]);
            try {
                Postman::send(Postman::NEWS, $row->subscriber->email, self::mail($n, $row->subscriber));
                $row->update(['status' => 'gitti', 'sent_at' => now(), 'error' => null]);
                [$sent, $failedInRow] = [$sent + 1, 0];
            } catch (Throwable $e) {
                report($e);
                $why = Postman::explain($e);
                $code = preg_match('/code "(\d{3})"/', $e->getMessage(), $m) ? (int) $m[1] : 0;

                // Adrese özel ret mi, yoksa hesap ya da bağlantı sorunu mu?
                if ($e instanceof TransportExceptionInterface && ($code < 400 || in_array($code, [421, 454, 530, 534, 535], true))) {
                    $row->update(['status' => 'sirada', 'attempts' => $row->attempts - 1]);
                    Newsletter::whereKey($n->id)->toBase()->update(['problem' => $why]);

                    return $sent;
                }
                $final = $code >= 500 || $row->attempts >= self::TRIES || ! $e instanceof TransportExceptionInterface;
                $row->update(['status' => $final ? 'hata' : 'sirada', 'error' => mb_substr($why, 0, 290)]);

                if (++$failedInRow >= 10) {
                    $n->forceFill(['status' => NewsletterStatus::Paused, 'problem' => "Art arda 10 adrese gidemedi, gönderim durduruldu. {$why}"])->saveQuietly();

                    return $sent;
                }
            }
        }

        if ($sent) {
            Newsletter::whereKey($n->id)->toBase()->update(['problem' => null]);
        }
        if (! NewsletterDelivery::where('newsletter_id', $n->id)->whereIn('status', ['sirada', 'gidiyor'])->exists()) {
            $n->forceFill(['status' => NewsletterStatus::Sent, 'finished_at' => now(), 'problem' => null])->saveQuietly();
        }

        return $sent;
    }

    public static function mail(Newsletter $n, ?Subscriber $to, ?string $locale = null): SiteMail
    {
        $locale ??= $to?->locale ?? 'tr';

        return new SiteMail($n->localized('subject', $locale), self::parts($n, $locale), $locale, $n->localized('intro', $locale) ?: null, lroute('newsletter.leave', $to?->token ?? str_repeat('0', 48), $locale));
    }

    /** Bölümlerin e-posta hâli; görseller posta programlarının açabildiği JPG'ye çevrilir @return list<array<int, mixed>> */
    private static function parts(Newsletter $n, string $locale): array
    {
        static $made = [];
        $key = "{$n->id}.{$locale}.".sha1(json_encode($n->body));

        return $made[$key] ??= self::inLocale($locale, fn () => [
            ['baslik', $n->localized('subject', $locale)],
            ...Blocks::present($n->body)->map(fn (array $b) => match ($b['tur']) {
                'metin' => ['html', preg_replace('~href="(?=/)~', 'href="'.rtrim(url('/'), '/'), $b['html'])],
                'gorsel' => ($src = MediaStore::forMail($b['media'])) ? ['gorsel', $src, $b['alt'], $b['yazi']] : null,
                'alinti' => ['alinti', $b['soz'], $b['kim']],
                'kitap' => ['kitaplar', $b['books']->map(function ($book) {
                    $e = $book->edition(app()->getLocale());

                    return ['ad' => $book->label(), 'adres' => lroute('books.show', $book->slug), 'kapak' => $e?->front ? MediaStore::forMail($e->front, 340) : null, 'fiyat' => $e?->price !== null ? tl($e->price) : null];
                })->all()],
                'dugme' => ['dugme', $b['yazi'], $b['link']['dis'] ? $b['link']['adres'] : url($b['link']['adres'])],
                default => null,
            })->filter()->values()->all(),
        ]);
    }

    private static function inLocale(string $locale, callable $work): mixed
    {
        $old = app()->getLocale();
        app()->setLocale($locale);
        try {
            return $work();
        } finally {
            app()->setLocale($old);
        }
    }

    /** @return array{toplam: int, gitti: int, hata: int, sirada: int} */
    public static function counts(Newsletter $n): array
    {
        $by = NewsletterDelivery::where('newsletter_id', $n->id)->groupBy('status')->selectRaw('status, count(*) as adet')->pluck('adet', 'status');

        return ['toplam' => (int) $by->sum(), 'gitti' => (int) ($by['gitti'] ?? 0), 'hata' => (int) ($by['hata'] ?? 0), 'sirada' => (int) (($by['sirada'] ?? 0) + ($by['gidiyor'] ?? 0))];
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\SubscriberStatus;
use App\Jobs\SendConfirmation;
use App\Models\Subscriber;
use App\Support\Mailing;
use App\Support\Shield;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Bülten üyeliği: kişi e-postasındaki bağlantıyla onaylamadan üye olmaz, tek tıkla çıkar. */
class NewsletterController extends Controller
{
    private const PER_HOUR = 10;

    /** Bütün ziyaretçiler için toplam: site, başkalarına onay e-postası yağdırmak için kullanılamasın */
    private const ALL_PER_HOUR = 150;

    public function page(): View
    {
        abort_unless(Mailing::open(), 404);

        return view('site.bulten', ['adim' => 'form']);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless(Mailing::open(), 404);
        $email = is_string($request->input('eposta')) ? Subscriber::normal($request->input('eposta')) : '';

        if (Validator::make(['e' => $email], ['e' => 'required|max:190|email:rfc,filter'])->fails()) {
            return $this->reply($request, t('form.hata_eposta'), 422, 'eposta');
        }
        if (! $request->boolean('izin')) {
            return $this->reply($request, t('bulten.hata_izin'), 422, 'izin');
        }
        $key = 'bulten:'.Shield::who($request);
        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR) || RateLimiter::tooManyAttempts('bulten:hepsi', self::ALL_PER_HOUR)) {
            Shield::noteOnce($request, 'hiz');

            return $this->reply($request, t('form.hata_hiz'), 429);
        }
        RateLimiter::hit($key, 3600);
        RateLimiter::hit('bulten:hepsi', 3600);

        if (filled($request->input('site'))) {
            Shield::noteOnce($request, 'robot');
        } else {
            self::invite($email, app()->getLocale(), 'site', t('bulten.izin'));
        }

        // Adres zaten üye olsa da aynı cevap verilir: kimin üye olduğu dışarıdan anlaşılmasın
        return $this->reply($request, t('bulten.alindi'), 200);
    }

    /** Onay e-postası gönderir. Aynı adrese on dakikada bir, günde en çok üç kez. @return bool gönderildi mi */
    public static function invite(string $email, string $locale, string $source, ?string $consent): bool
    {
        $subscriber = Subscriber::withTrashed()->firstOrNew(['email' => $email]);
        if ($subscriber->exists && ! $subscriber->trashed() && $subscriber->status === SubscriberStatus::Active) {
            return false;
        }
        if ($subscriber->exists && $subscriber->asked_at?->gt(now()->subMinutes(10))) {
            return false;
        }
        if (! RateLimiter::attempt('bulten-onay:'.hash('sha256', $email), 3, fn () => true, 86400)) {
            return false;
        }
        $subscriber->fill(['locale' => $locale, 'status' => SubscriberStatus::Waiting, 'source' => $source, 'consent' => $consent, 'asked_at' => now(), 'confirmed_at' => null, 'left_at' => null]);
        $subscriber->deleted_at = null;
        // Ziyaretçi kaydı işlem günlüğüne yazılmaz; gizli anahtar burada verilir
        $subscriber->token ??= Str::random(48);
        $subscriber->saveQuietly();
        SendConfirmation::dispatch($subscriber->id);

        return true;
    }

    /** Posta programları bağlantıları kendiliğinden açabildiği için onay, sayfadaki düğmeyle verilir */
    public function confirm(Request $request, string $token): View|RedirectResponse
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();

        if ($request->isMethod('post')) {
            if ($subscriber->status !== SubscriberStatus::Active) {
                $subscriber->fill(['status' => SubscriberStatus::Active, 'confirmed_at' => now(), 'left_at' => null])->saveQuietly();
            }

            return redirect()->to(lroute('newsletter.confirm', $token));
        }

        return view('site.bulten', ['adim' => $subscriber->status === SubscriberStatus::Active ? 'uye' : 'onay', 'subscriber' => $subscriber]);
    }

    public function leave(Request $request, string $token): View|RedirectResponse|Response
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();

        if ($request->isMethod('post')) {
            if ($subscriber->status !== SubscriberStatus::Left) {
                $subscriber->fill(['status' => SubscriberStatus::Left, 'left_at' => now()])->saveQuietly();
            }

            // Posta programındaki "Abonelikten çık" düğmesi yönlendirme kabul etmez
            return $request->input('List-Unsubscribe') === 'One-Click' ? response('OK') : redirect()->to(lroute('newsletter.leave', $token));
        }

        return view('site.bulten', ['adim' => $subscriber->status === SubscriberStatus::Left ? 'ciktiniz' : 'cikis', 'subscriber' => $subscriber]);
    }

    private function reply(Request $request, string $message, int $status, ?string $field = null): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mesaj' => $message, 'hatalar' => (object) ($field ? [$field => $message] : [])], $status);
        }

        return redirect()->to(lroute('newsletter').($status === 200 ? '?form=alindi-bulten' : '?form=hata-bulten').'#form-bulten')->with('form_hata', $message)->withInput($request->only('eposta'));
    }
}

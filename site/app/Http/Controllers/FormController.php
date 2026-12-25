<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Jobs\SendFormMail;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Support\FormFields;
use App\Support\Shield;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Sitedeki formlardan gelen başvuru. IP adresi saklanmaz, yalnız hız sınırı için kısa süre sayılır. */
class FormController extends Controller
{
    private const PER_HOUR = 8;

    /** Bütün ziyaretçiler için toplam; robot saldırısında diski ve posta kutusunu korur */
    private const ALL_PER_HOUR = 300;

    /** Yüklenen dosyaların toplamı (MB, 24 saatte): bir adresten ve bütün siteden. Diskin bilerek doldurulmasını önler. */
    private const FILES_MB = 200;

    private const ALL_FILES_MB = 3000;

    public function __invoke(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $form = Form::open()->findOrFail($id);
        ['answers' => $answers, 'files' => $files, 'errors' => $errors] = FormFields::read($request, $form);
        if (! $request->boolean('yetiskin')) {
            $errors['yetiskin'] = t('form.hata_yetiskin');
        }
        if ($errors) {
            return $this->reply($request, $form, count($errors) === 1 ? reset($errors) : t('form.hata_genel'), 422, $errors);
        }

        $key = 'form:'.Shield::who($request);
        $size = (int) ceil(collect($files)->sum(fn ($f) => $f['file']->getSize()) / 1048576);
        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR) || RateLimiter::tooManyAttempts('form:hepsi', self::ALL_PER_HOUR)
            || ($size && (RateLimiter::attempts("{$key}:mb") + $size > self::FILES_MB || RateLimiter::attempts('form:mb') + $size > self::ALL_FILES_MB))) {
            Shield::noteOnce($request, 'hiz');

            return $this->reply($request, $form, t('form.hata_hiz'), 429);
        }
        RateLimiter::hit($key, 3600);
        RateLimiter::hit('form:hepsi', 3600);
        if ($size) {
            RateLimiter::increment("{$key}:mb", 86400, $size);
            RateLimiter::increment('form:mb', 86400, $size);
        }

        $thanks = $form->localized('success') ?: t('form.alindi');
        // Görünmeyen kutuyu dolduran robottur; ona da "alındı" denir. Çift tıklamayla gelen aynı başvuru da bir kez yazılır.
        $same = 'form-ayni:'.sha1($form->id.json_encode($answers).collect($files)->map(fn ($f) => hash_file('sha256', $f['file']->getRealPath()))->join(''));
        $robot = filled($request->input('site'));
        if ($robot || ! Cache::add($same, 1, 600)) {
            $robot && Shield::noteOnce($request, 'robot');

            return $this->reply($request, $form, $thanks, 200);
        }

        [$answers, $folder] = FormFields::store($answers, $files);
        $first = fn (string $type) => collect($answers)->firstWhere('type', $type)['value'] ?? null;
        $spam = $this->looksLikeSpam($answers);

        $submission = new FormSubmission([
            'form_id' => $form->id, 'form_name' => $form->name, 'status' => $spam ? SubmissionStatus::Spam : SubmissionStatus::Fresh,
            'sender' => Str::limit((string) ($first('metin') ?? $first('eposta')), 150) ?: null, 'email' => $first('eposta'),
            'answers' => $answers, 'locale' => app()->getLocale(), 'page' => $this->path($request), 'folder' => $folder,
        ]);
        $submission->notice_state = ! $spam && $form->notify ? 'bekliyor' : null;
        $submission->reply_state = ! $spam && $form->reply_on && $submission->email && $this->mayAutoReply($submission->email) ? 'bekliyor' : null;
        $submission->saveQuietly();

        foreach (['notice', 'reply'] as $what) {
            if ($submission->{"{$what}_state"}) {
                SendFormMail::dispatch($submission->id, $what);
            }
        }

        return $this->reply($request, $form, $thanks, 200);
    }

    /** Bağlantı dolu ilan yazıları "İstenmeyen" sekmesine düşer; silinmez, yalnız e-posta üretmez */
    private function looksLikeSpam(array $answers): bool
    {
        $text = collect($answers)->pluck('value')->join("\n");

        return preg_match('~\[url|<a\s+href~i', $text) || preg_match_all('~https?://|www\.~i', $text) > 3;
    }

    /** Başkasının adresini yazıp onu e-postaya boğmasınlar: bir adrese günde en çok üç otomatik cevap */
    private function mayAutoReply(string $email): bool
    {
        $key = 'form-cevap:'.hash('sha256', mb_strtolower($email));

        return RateLimiter::attempt($key, 3, fn () => true, 86400);
    }

    /** Formun durduğu sayfa; yalnız site içi yol kabul edilir */
    private function path(Request $request): string
    {
        $path = $request->input('sayfa');

        return is_string($path) && strlen($path) <= 200 && preg_match('~^/(?:[a-z0-9-]+(?:/[a-z0-9-]+)*)?$~', $path) ? $path : parse_url(lroute('contact'), PHP_URL_PATH);
    }

    /** @param array<string, string> $errors */
    private function reply(Request $request, Form $form, string $message, int $status, array $errors = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mesaj' => $message, 'hatalar' => (object) $errors], $status);
        }
        $back = url($this->path($request)).'?form='.($status === 200 ? 'alindi' : 'hata')."-{$form->id}#form-{$form->id}";

        return $status === 200 ? redirect()->to($back)
            : redirect()->to($back)->with('form_hata', $message)->with('form_hatalar', $errors)->withInput(Arr::where($request->except('site', 'sayfa'), fn ($v) => is_string($v) || is_array($v)));
    }
}

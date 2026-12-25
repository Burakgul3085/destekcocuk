<?php

namespace App\Support;

use App\Enums\NewsletterStatus;
use App\Enums\TranslationStatus;
use App\Filament\Pages\MailSettings;
use App\Filament\Pages\Security;
use App\Filament\Pages\SiteInfo;
use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\MailAccount;
use App\Models\Newsletter;
use App\Models\TranslationState;
use App\Models\User;
use App\Support\Translation\Translator;
use Illuminate\Support\Facades\Cache;

/** Panelin başında görünen uyarılar: e-postalar gidiyor mu, arka plan işleri çalışıyor mu? */
class Health
{
    /** Zamanlayıcı dakikada bir uğrar */
    public static function beat(): void
    {
        Cache::put('nabiz', now()->getTimestamp(), 86400);
    }

    public static function schedulerRuns(): bool
    {
        return (int) Cache::get('nabiz') > now()->subMinutes(5)->getTimestamp();
    }

    /** @return list<array{0: string, 1: string, 2?: string}> [başlık, açıklama, düzeltileceği yer] */
    public static function problems(User $user): array
    {
        $out = [];
        if (app()->isProduction() && config('app.debug')) {
            $out[] = ['Sitede hata ayrıntıları açık', 'Bir hata olursa ziyaretçi sitenin iç bilgilerini görebilir. Siteyi kuran kişiye haber verin (APP_DEBUG=false olmalı).'];
        }
        if (app()->isProduction() && ! str_starts_with((string) config('app.url'), 'https://')) {
            $out[] = ['Site güvenli bağlantı (https) kullanmıyor', 'Giriş bilgileri şifresiz gidebilir. Siteyi kuran kişiye haber verin.'];
        }
        if ($user->isSuperAdmin() && $wrong = ShieldReport::alarm()) {
            $out[] = ["Son 24 saatte {$wrong} hatalı panel girişi oldu", 'Biri şifre tahmin etmeye çalışıyor olabilir. Hiçbiri içeri giremedi; ayrıntısına bakın.', Security::getUrl()];
        }
        $fix = $user->isSuperAdmin() ? '“E-posta ayarları” ekranından girin.' : 'Süper yönetici “E-posta ayarları” ekranından girebilir.';

        if (! Postman::ready(Postman::NOTICE)) {
            $out[] = ['E-posta gönderim hesabı girilmemiş', "Form bildirimleri, otomatik cevaplar ve şifre yenileme e-postaları gönderilemiyor. {$fix}", ...($user->isSuperAdmin() ? [MailSettings::getUrl()] : [])];
        }
        foreach (MailAccount::whereNotNull('last_error')->get() as $account) {
            $out[] = ["{$account->activityTitle()} e-posta gönderemiyor", (string) $account->last_error];
        }
        $silent = Form::open()->get()->filter(fn (Form $f) => ! $f->notify)->pluck('name');
        if ($silent->isNotEmpty()) {
            $out[] = ['Bildirim adresi olmayan form var', $silent->join(', ').': yeni başvuru gelince kimseye e-posta gitmez, yalnız Gelen mesajlar bölümüne düşer. Formlar bölümünden adres ekleyin.', FormResource::getUrl()];
        }
        if (FormSubmission::where(fn ($q) => $q->where('notice_state', 'bekliyor')->orWhere('reply_state', 'bekliyor'))->whereNull('mail_error')->where('created_at', '<', now()->subMinutes(15))->exists()) {
            $out[] = ['E-postalar sırada bekliyor', 'Sunucudaki arka plan işleri çalışmıyor olabilir. Siteyi kuran kişiye haber verin.'];
        }
        if (Newsletter::where('status', NewsletterStatus::Sending)->exists() && ! self::schedulerRuns()) {
            $out[] = ['Bülten ilerlemiyor', 'Sunucudaki zamanlayıcı çalışmıyor. Siteyi kuran kişiye haber verin.'];
        }
        if (Translator::enabled() && TranslationState::whereIn('status', [TranslationStatus::Waiting, TranslationStatus::Failed])->exists()) {
            if ($problem = Translator::problem()) {
                $out[] = ['Otomatik çeviri çalışmıyor', "{$problem} Türkçe içerik etkilenmez; İngilizcesini elle yazabilirsiniz. Siteyi kuran kişiye haber verin."];
            } elseif (TranslationState::where('status', TranslationStatus::Waiting)->where('updated_at', '<', now()->subMinutes(30))->whereNull('retry_at')->exists() && ! self::schedulerRuns()) {
                $out[] = ['Çeviriler sırada bekliyor', 'Sunucudaki zamanlayıcı çalışmıyor. Siteyi kuran kişiye haber verin.'];
            }
        }

        $company = ($gaps = Legal::gaps()) && Company::missing();
        foreach ($gaps as $title => $count) {
            $out[] = ["“{$title}” sayfasında doldurulmamış {$count} yer var", 'Sitede renkli görünen köşeli ayraç içindeki yerleri '.($company ? '“Site ve şirket bilgileri” ekranından' : 'Diğer sayfalar bölümünden').' doldurun. Metni yayından önce bir avukat onaylamalı.', $company ? SiteInfo::getUrl(['tab' => 'sirket']) : PageResource::getUrl()];
        }

        return $out;
    }
}

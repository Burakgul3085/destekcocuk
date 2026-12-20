<?php

namespace App\Notifications;

use App\Mail\SiteMail;
use Filament\Auth\Notifications\ResetPassword;

/** Şifre yenileme e-postası; panelde girilen hesapla, sitenin kendi görünümüyle gider */
class PasswordLink extends ResetPassword
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function via($notifiable): array
    {
        return [PostmanChannel::class];
    }

    public function toPost(mixed $notifiable): SiteMail
    {
        $minutes = (int) config('auth.passwords.users.expire');

        return new SiteMail('Yönetim paneli şifrenizi yenileyin', [
            ['baslik', 'Şifrenizi yenileyin'], ['yazi', "Merhaba {$notifiable->name},\n\nYönetim paneli için yeni şifre istediniz. Aşağıdaki düğmeyle yeni şifrenizi belirleyin."],
            ['dugme', 'Yeni şifre belirle', $this->url], ['kucuk', "Bağlantı {$minutes} dakika geçerlidir. Bunu siz istemediyseniz bir şey yapmanız gerekmez, şifreniz değişmez."],
        ]);
    }
}

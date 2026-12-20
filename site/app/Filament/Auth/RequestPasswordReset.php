<?php

namespace App\Filament\Auth;

use App\Support\Postman;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as Base;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;

/** Şifremi unuttum. Adres kayıtlı olsun olmasın aynı cevap verilir: kimin yönetici olduğu dışarıdan anlaşılmaz. */
class RequestPasswordReset extends Base
{
    #[Exposed]
    public function request(): void
    {
        if (! Postman::ready(Postman::NOTICE)) {
            Notification::make()->warning()->title('E-posta gönderilemiyor')->body('Sitenin gönderim hesabı henüz girilmemiş. Şifrenizi bir süper yönetici “Yöneticiler” ekranından yenileyebilir.')->persistent()->send();

            return;
        }

        parent::request();
    }

    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()->success()->title('İsteğiniz alındı')->body('Bu adres kayıtlıysa birkaç dakika içinde şifre yenileme bağlantısı gelir. Gelmezse istenmeyen klasörüne bakın.')->persistent();
    }

    protected function getFailureNotification(string $status): ?Notification
    {
        $this->form->fill();

        return $this->getSentNotification($status);
    }
}

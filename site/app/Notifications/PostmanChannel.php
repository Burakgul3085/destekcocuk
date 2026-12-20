<?php

namespace App\Notifications;

use App\Support\Postman;
use Illuminate\Notifications\Notification;
use Throwable;

/** Panel bildirimlerini, panelde girilen e-posta hesabıyla gönderen kanal */
class PostmanChannel
{
    public function send(mixed $notifiable, Notification $notification): void
    {
        try {
            Postman::send(Postman::NOTICE, $notifiable->email, $notification->toPost($notifiable));
        } catch (Throwable $e) {
            // Kuyrukta yeniden denenir; kuyruk yoksa sayfa hata vermez, sorun panelin uyarılarında görünür
            report($e);
            if (config('queue.default') !== 'sync') {
                throw $e;
            }
        }
    }
}

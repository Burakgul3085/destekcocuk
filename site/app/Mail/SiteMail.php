<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Sitenin bütün e-postaları. İçerik parçalardan oluşur; aynı parçalar hem renkli hem düz yazı hâline çevrilir.
 * Parçalar: ['baslik', yazı], ['yazi', yazı], ['kucuk', yazı], ['dugme', yazı, adres], ['tablo', [[ad, değer], ...]],
 * ['html', temizlenmiş html], ['gorsel', adres, açıklama, alt yazı], ['alinti', söz, kim], ['kitaplar', [[ad, adres, kapak, fiyat], ...]]
 */
class SiteMail extends Mailable
{
    /** @param list<array<int, mixed>> $parts */
    public function __construct(public string $title, public array $parts, public string $language = 'tr', public ?string $preheader = null, public ?string $leave = null, ?string $answerTo = null, private bool $automatic = true)
    {
        $this->locale($language);
        if ($answerTo) {
            $this->replyTo($answerTo);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trim(preg_replace('/\s+/u', ' ', $this->title)));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.site', text: 'mail.duz');
    }

    /** Posta programlarındaki "Abonelikten çık" düğmesi */
    public function headers(): Headers
    {
        return new Headers(text: match (true) {
            $this->leave !== null => ['List-Unsubscribe' => "<{$this->leave}>", 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
            $this->automatic => ['Auto-Submitted' => 'auto-generated'],
            default => [],
        });
    }
}

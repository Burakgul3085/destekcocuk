<?php

namespace App\Support;

use App\Models\MailAccount;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Sitenin postacısı: panelde girilen hesapla e-posta gönderir.
 * Hesap girilmemişse gönderemez ve bunu açıkça söyler. Yalnız geliştirme bilgisayarında, hesap yokken e-postalar kayıt dosyasına yazılır.
 */
class Postman
{
    public const NOTICE = 'bildirim';

    public const NEWS = 'bulten';

    private const TIMEOUT = 20;

    /** @var array<string, string> Kurulmuş bağlantının ayar özeti; ayar değişince bağlantı yenilenir */
    private static array $built = [];

    public static function account(string $kind): ?MailAccount
    {
        $account = MailAccount::where('kind', $kind)->first();
        if ($account?->use_notice) {
            $account = MailAccount::where('kind', self::NOTICE)->first();
        }

        return $account && filled($account->host) && filled($account->from_address) ? $account : null;
    }

    /** Geliştirme bilgisayarında gerçek gönderim yerine kayıt dosyası */
    public static function pretending(string $kind): bool
    {
        return ! app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true) && ! self::account($kind);
    }

    public static function ready(string $kind): bool
    {
        return self::account($kind) !== null || self::pretending($kind);
    }

    /** Gönderemezse hata fırlatır; okunur açıklaması: explain() */
    public static function send(string $kind, string $to, Mailable $mail): void
    {
        $account = self::account($kind);
        if (! $account && ! self::pretending($kind)) {
            throw new RuntimeException('E-posta gönderim hesabı girilmemiş.');
        }

        try {
            self::prepare($mail, $account);
            Mail::mailer($account ? self::mailer($account) : config('mail.default'))->to($to)->send($mail);
        } catch (Throwable $e) {
            if ($account) {
                MailAccount::whereKey($account->getKey())->toBase()->update(['last_error_at' => now(), 'last_error' => self::explain($e)]);
            }
            throw $e;
        }

        if ($account && ($account->last_error || ! $account->last_ok_at?->gt(now()->subMinute()))) {
            MailAccount::whereKey($account->getKey())->toBase()->update(['last_ok_at' => now(), 'last_error' => null, 'last_error_at' => null]);
        }
    }

    private static function prepare(Mailable $mail, ?MailAccount $account): void
    {
        $mail->from($account->from_address ?? config('mail.from.address'), $account?->from_name ?: (string) Settings::get('site.name'));
        if ($account?->reply_to && $mail->replyTo === []) {
            $mail->replyTo($account->reply_to);
        }
    }

    private static function mailer(MailAccount $account): string
    {
        $name = "hesap-{$account->kind}";
        $config = [
            'transport' => 'smtp', 'scheme' => $account->encryption === 'ssl' ? 'smtps' : 'smtp', 'host' => $account->host, 'port' => $account->port,
            'username' => $account->username, 'password' => $account->password, 'timeout' => self::TIMEOUT,
            'auto_tls' => $account->encryption !== 'yok', 'require_tls' => $account->encryption === 'tls',
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
        ];
        $hash = hash('sha256', json_encode($config));

        if ((self::$built[$name] ?? null) !== $hash || config("mail.mailers.{$name}") === null) {
            config(["mail.mailers.{$name}" => $config]);
            Mail::purge($name);
            self::$built[$name] = $hash;
        }

        return $name;
    }

    /** Sunucunun İngilizce hatasını yöneticinin anlayacağı cümleye çevirir */
    public static function explain(Throwable $e): string
    {
        $text = $e->getMessage();

        return match (true) {
            (bool) preg_match('/\b(534|535|530)\b|authenticat/i', $text) => 'Kullanıcı adı ya da şifre kabul edilmedi. Yandex ve Google’da hesabın kendi şifresi değil, “uygulama şifresi” yazılmalı.',
            (bool) preg_match('/getaddrinfo|name or service|no such host|php_network_getaddresses/i', $text) => 'Sunucu adı bulunamadı. Yazımını kontrol edin.',
            (bool) preg_match('/crypto|certificate|SSL (operation|routines)|STARTTLS|TLS (required|support)/i', $text) => 'Güvenli bağlantı kurulamadı. Şifreleme ile port birbirini tutmuyor olabilir: 465 için SSL, 587 için TLS seçin.',
            (bool) preg_match('/connection could not|timed out|refused|unreachable|connection to .* has been closed/i', $text) => 'Sunucuya ulaşılamadı. Sunucu adını ve port numarasını kontrol edin.',
            (bool) preg_match('/code "(550|551|553)"/', $text) => 'Sunucu gönderen adresini ya da alıcının adresini kabul etmedi.',
            $e instanceof RuntimeException && ! str_contains($e::class, '\\') => Str::limit($text, 200),
            default => 'Sunucu e-postayı kabul etmedi: '.Str::limit(preg_replace('/\s+/', ' ', strip_tags($text)), 200),
        };
    }
}

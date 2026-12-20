<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/** E-posta gönderim hesabı. Şifre veritabanında şifrelenmiş durur, panelde ve günlükte hiç görünmez. */
#[Fillable(['use_notice', 'host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name', 'reply_to', 'per_hour'])]
#[Hidden(['password'])]
class MailAccount extends Model
{
    use RecordsActivity;

    public const KINDS = ['bildirim' => 'Bildirim hesabı', 'bulten' => 'Bülten hesabı'];

    public const ENCRYPTIONS = ['ssl' => 'SSL (genelde 465)', 'tls' => 'TLS (genelde 587)', 'yok' => 'Şifreleme yok'];

    protected $casts = ['password' => 'encrypted', 'use_notice' => 'boolean', 'last_ok_at' => 'datetime', 'last_error_at' => 'datetime'];

    public function activityTitle(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public static function activityNoun(): string
    {
        return 'e-posta ayarını';
    }

    public static function activityFields(): array
    {
        return ['use_notice' => 'Bildirim hesabını kullan', 'host' => 'Sunucu', 'port' => 'Port', 'encryption' => 'Şifreleme', 'username' => 'Kullanıcı adı', 'from_address' => 'Gönderen adresi', 'from_name' => 'Gönderen adı', 'reply_to' => 'Yanıt adresi', 'per_hour' => 'Saatlik sınır'];
    }
}

<?php

namespace App\Models;

use App\Enums\SubscriberStatus;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Bülten üyesi. E-postasındaki bağlantıyla onaylamadan kimseye bülten gitmez. */
#[Fillable(['email', 'locale', 'status', 'consent', 'source', 'asked_at', 'confirmed_at', 'left_at'])]
class Subscriber extends Model
{
    use RecordsActivity, Trashable;

    /** Onaylanmayan kayıt bu kadar gün sonra silinir */
    public const WAIT_DAYS = 30;

    protected $casts = ['status' => SubscriberStatus::class, 'asked_at' => 'datetime', 'confirmed_at' => 'datetime', 'left_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Subscriber $s) {
            $s->token = Str::random(48);
        });
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => self::normal($value));
    }

    public static function normal(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    /** Günlükte adres yazmaz */
    public function activityTitle(): string
    {
        return "Üye #{$this->getKey()}";
    }

    public function trashTitle(): string
    {
        return $this->email;
    }

    public static function activityNoun(): string
    {
        return 'bülten üyesini';
    }

    public static function activityFields(): array
    {
        return ['status' => 'Durum', 'locale' => 'Dil'];
    }

    public static function trashLabel(): string
    {
        return 'Bülten üyesi';
    }

    public static function prune(): int
    {
        return static::withTrashed()->where('status', SubscriberStatus::Waiting)->where('asked_at', '<', now()->subDays(self::WAIT_DAYS))->toBase()->delete();
    }
}

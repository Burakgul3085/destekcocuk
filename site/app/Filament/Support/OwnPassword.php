<?php

namespace App\Filament\Support;

use App\Support\Shield;
use Closure;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Önemli işlemlerden önce yöneticinin kendi şifresi yeniden sorulur:
 * açık unutulmuş bir bilgisayardan yönetici eklenemez, e-posta hesabı değiştirilemez, günlük silinemez.
 */
class OwnPassword
{
    private const TRIES = 5;

    public static function field(string $name = 'own_password'): TextInput
    {
        return TextInput::make($name)->label('Kendi şifreniz')->password()->autocomplete('current-password')->required()->maxLength(200)->columnSpanFull()
            ->helperText('Bu önemli bir işlem. Gerçekten siz olduğunuzu anlamak için panele girdiğiniz şifreyi yazın.')
            ->validationMessages(['required' => 'Devam etmek için kendi şifrenizi yazın.'])
            ->rule('bail')->string()->rule(fn () => self::check(...));
    }

    private static function check(string $attribute, mixed $value, Closure $fail): void
    {
        $user = auth()->user();
        $key = 'onay-sifresi:'.$user?->getKey();
        if (! $user || RateLimiter::tooManyAttempts($key, self::TRIES)) {
            $fail('Çok fazla yanlış deneme yapıldı. '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' dakika sonra yeniden deneyin.');

            return;
        }
        if (! Hash::check((string) $value, $user->getAuthPassword())) {
            RateLimiter::hit($key, 900);
            Shield::note('sifre');
            $fail('Şifre yanlış. Panele girerken yazdığınız şifreyi yazın.');

            return;
        }
        RateLimiter::clear($key);
    }
}

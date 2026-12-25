<?php

namespace App\Filament\Auth;

use App\Providers\AppServiceProvider;
use App\Support\Shield;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Filament'in adres (IP) başına sınırına ek olarak hesap başına ve ev bağlantısı başına da deneme sınırı koyar. */
class Login extends BaseLogin
{
    /** 15 dakikada en çok bu kadar yanlış: bir hesaba (nereden gelirse gelsin) ve bir adresten (hangi hesaba olursa olsun) */
    public const PER_ACCOUNT = 20;

    public const PER_ADDRESS = 15;

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $email = is_scalar($this->data['email'] ?? null) ? (string) $this->data['email'] : '';
        $account = AppServiceProvider::loginKey($email);
        $address = AppServiceProvider::addressKey(request());
        // Hesabı kilitlemek için bilerek yanlış deneyen biri, daha önce buradan giren gerçek yöneticiyi dışarıda bırakamaz
        $known = Cache::has(AppServiceProvider::knownKey($email, request()));
        $locked = match (true) {
            RateLimiter::tooManyAttempts($address, self::PER_ADDRESS) => $address,
            ! $known && RateLimiter::tooManyAttempts($account, self::PER_ACCOUNT) => $account,
            default => null,
        };
        if ($locked) {
            Shield::noteOnce(request(), 'kilit');
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($locked) / 60));
            throw ValidationException::withMessages(['data.email' => "Çok fazla hatalı deneme yapıldı. {$minutes} dakika sonra yeniden deneyin."]);
        }

        return parent::authenticate();
    }
}

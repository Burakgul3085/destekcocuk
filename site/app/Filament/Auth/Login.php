<?php

namespace App\Filament\Auth;

use App\Providers\AppServiceProvider;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Filament'in adres (IP) başına sınırına ek olarak hesap başına da deneme sınırı koyar. */
class Login extends BaseLogin
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $key = AppServiceProvider::loginKey((string) ($this->data['email'] ?? ''));

        if (RateLimiter::tooManyAttempts($key, 20)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            throw ValidationException::withMessages(['data.email' => "Çok fazla hatalı deneme yapıldı. {$minutes} dakika sonra yeniden deneyin."]);
        }

        return parent::authenticate();
    }
}

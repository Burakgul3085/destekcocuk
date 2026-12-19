<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/** Şifresini başkasının belirlediği yönetici, kendi şifresini koymadan paneli kullanamaz. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('filament.*.auth.*', 'filament.*.multi-factor-authentication.*') && ! $request->is('livewire*')) {
            return redirect()->to(Filament::getProfileUrl());
        }

        return $next($request);
    }
}

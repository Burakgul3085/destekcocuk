<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

// Yetki, durum ve iki adımlı giriş alanları toplu atamaya kapalıdır
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable, RecordsActivity, Trashable;

    protected $attributes = ['role' => 'admin', 'is_active' => true, 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Panelden, komuttan ya da başka koddan: son süper yönetici hiçbir yolla kaybolamaz
        static::updating(function (User $user) {
            if (($user->isDirty('role') || $user->isDirty('is_active')) && ! ($user->isSuperAdmin() && $user->is_active)) {
                $user->guardLastSuperAdmin();
            }
        });
        static::deleting(fn (User $user) => $user->trashed() ?: $user->guardLastSuperAdmin());
    }

    private function guardLastSuperAdmin(): void
    {
        $wasSuper = $this->getOriginal('role') === Role::SuperAdmin && $this->getOriginal('is_active');

        if ($wasSuper && ! static::whereKeyNot($this->getKey())->where('role', Role::SuperAdmin)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['role' => 'Sitede en az bir etkin süper yönetici kalmalı.']);
        }
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower(trim($value), 'UTF-8'));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    /** Her istekte denetlenir: pasife alınan yöneticinin açık oturumu da o anda biter. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ! $this->trashed();
    }

    public static function activityNoun(): string
    {
        return 'yöneticiyi';
    }

    public static function activityFields(): array
    {
        return ['name' => 'Ad', 'email' => 'E-posta', 'role' => 'Yetki', 'is_active' => 'Hesap'];
    }

    public static function trashLabel(): string
    {
        return 'Yönetici';
    }
}

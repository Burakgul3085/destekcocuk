<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use App\Support\Legal;
use App\Support\Texts;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Texts::sync();
        Legal::install();

        // Deneme hesabı yalnız yerel bilgisayarda, .env'deki bilgilerle açılır
        if (app()->isLocal() && ($email = env('ADMIN_EMAIL')) && ($password = env('ADMIN_PASSWORD')) && ! User::where('email', $email)->exists()) {
            (new User(['name' => 'Deneme Yöneticisi', 'email' => $email, 'password' => $password]))->forceFill(['role' => Role::SuperAdmin])->save();
        }
    }
}

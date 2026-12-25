<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'yonetici:olustur';

    protected $description = 'Sunucuda ilk süper yöneticiyi oluşturur (şifre ekranda görünmez)';

    public function handle(): int
    {
        $data = [
            'name' => text('Ad soyad', required: true),
            'email' => text('E-posta', required: true),
            'password' => password('Şifre (en az 12 karakter, harf ve rakam)', required: true),
        ];
        $check = Validator::make($data, ['name' => 'max:120', 'email' => 'email|max:190|unique:users,email', 'password' => Password::default()]);

        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        (new User($data))->forceFill(['role' => Role::SuperAdmin])->save();
        $this->info('Süper yönetici oluşturuldu. Giriş: '.url('yonetim'));

        return self::SUCCESS;
    }
}

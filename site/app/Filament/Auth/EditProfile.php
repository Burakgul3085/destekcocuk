<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

class EditProfile extends BaseEditProfile
{
    public function getSubheading(): ?string
    {
        return $this->getUser()->must_change_password ? 'Devam etmeden önce kendinize yeni bir şifre belirleyin.' : null;
    }

    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        if (filled($data['password'] ?? null)) {
            $record->forceFill(['must_change_password' => false]);
        }

        return parent::handleRecordUpdate($record, $data);
    }
}

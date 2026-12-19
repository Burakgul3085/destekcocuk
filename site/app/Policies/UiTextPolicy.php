<?php

namespace App\Policies;

use App\Models\UiText;
use App\Models\User;

/** Yazılar koddaki listeden gelir: düzenlenir, eklenip silinmez. */
class UiTextPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function update(User $user, UiText $text): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, UiText $text): bool
    {
        return false;
    }
}

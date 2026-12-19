<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** Doğrudan kullanılmaz; okuma ve yazma App\Support\Settings üzerinden yapılır. */
#[Unguarded]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = ['value' => 'json'];
}

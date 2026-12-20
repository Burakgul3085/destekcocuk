<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ana sayfa sahnesinin kaydedilmiş bir hâli (App\Support\Scene) */
class SceneVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['data' => 'array'];
}

<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/** Silinen kayıt çöp kutusuna gider; App\Support\Trash::DAYS gün sonra kendiliğinden silinir. */
trait Trashable
{
    use SoftDeletes;

    /** Çöp kutusunda görünen tür adı */
    abstract public static function trashLabel(): string;
}

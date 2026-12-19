<?php

namespace App\Models;

use App\Enums\Stock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_type', 'product_id', 'title', 'stock', 'locale'])]
class ShopClick extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['stock' => Stock::class];
}

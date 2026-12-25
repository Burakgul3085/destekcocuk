<?php

namespace App\Models;

use App\Enums\Stock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_type', 'product_id', 'title', 'stock', 'price', 'list_price', 'locale', 'device', 'source', 'came_from', 'place', 'is_first'])]
class ShopClick extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['stock' => Stock::class, 'is_first' => 'boolean'];
}

<?php

namespace App\Rules;

use App\Support\Shop;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ShopUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Shop::isAllowed((string) $value)) {
            $fail('Destek Dükkan’daki ürün sayfasının adresini yapıştırın. https://destekdukkan.com/ ile başlamalı.');
        }
    }
}

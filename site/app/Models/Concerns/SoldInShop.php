<?php

namespace App\Models\Concerns;

use App\Enums\Stock;
use App\Support\Shop;

/** Destek Dükkan'da satılan her şey (baskı, set): fiyat, stok ve Satın Al bağlantısı */
trait SoldInShop
{
    /** Satın Al adresindeki ve rapordaki tür adı */
    abstract public static function shopType(): string;

    abstract public function shopTitle(): string;

    protected function initializeSoldInShop(): void
    {
        $this->mergeCasts(['price' => 'decimal:2', 'list_price' => 'decimal:2', 'price_updated_at' => 'datetime', 'stock' => Stock::class]);
    }

    protected static function bootSoldInShop(): void
    {
        static::saving(function ($model) {
            if ($model->isDirty(['price', 'list_price'])) {
                $model->price_updated_at = now();
            }
        });
    }

    /** Çalışmayan düğme göstermemek için: adresi yoksa ya da tükendiyse satın alınamaz */
    public function buyable(): bool
    {
        return $this->stock !== Stock::SoldOut && Shop::isAllowed($this->shop_url);
    }

    public function buyUrl(): string
    {
        return lroute('buy', ['type' => static::shopType(), 'id' => $this->getKey()]);
    }

    public function oldPrice(): ?string
    {
        return $this->price !== null && $this->list_price !== null && (float) $this->list_price > (float) $this->price ? $this->list_price : null;
    }

    /** @return array<string, string> İşlem günlüğünde görünen adlar */
    protected static function shopFields(): array
    {
        return ['isbn' => 'ISBN', 'price' => 'Satış fiyatı', 'list_price' => 'Eski fiyat', 'stock' => 'Durum', 'shop_url' => 'Dükkan adresi'];
    }
}

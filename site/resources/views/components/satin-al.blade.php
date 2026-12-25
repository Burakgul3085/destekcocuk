{{-- Düğme yalnız gerçekten çalışacaksa çıkar: tükenen pasif, adresi girilmemiş olan hiç görünmez --}}
@props(['product', 'short' => false])
@php($key = $product->stock === App\Enums\Stock::Preorder ? 'onsiparis' : 'al')
@if ($product->stock === App\Enums\Stock::SoldOut)
    <span class="dugme al" aria-disabled="true">{{ t('durum.sold_out') }}</span>
@elseif ($product->buyable())
    <a class="dugme al" href="{{ $product->buyUrl() }}{{ $short ? '?y=alt' : '' }}" target="_blank" rel="noopener nofollow">{{ t($short ? "satin.{$key}.kisa" : "satin.{$key}") }}</a>
@endif

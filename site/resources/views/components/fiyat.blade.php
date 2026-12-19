@props(['product'])
@if ($product->price !== null)
    <span {{ $attributes->class('fiyat') }}><b>{{ tl($product->price) }}</b>@if ($product->oldPrice())<s><span class="gizli">{{ t('fiyat.eski') }} </span>{{ tl($product->oldPrice()) }}</s>@endif</span>
@endif

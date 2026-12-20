@props(['set'])
@php($tones = $set->tones())
<li style="--t0:{{ $tones[0] }};--t1:{{ $tones[1] }};--t2:{{ $tones[2] }}"><a href="{{ lroute('sets.show', $set->slug) }}">
    <span class="setgorsel">@if ($set->cover)<img src="{{ $set->cover->url(960) }}" alt="" width="{{ $set->cover->width }}" height="{{ $set->cover->height }}" loading="lazy">@elseif ($set->books->isNotEmpty())<x-yelpaze :books="$set->books" :link="false"/>@endif</span>
    <strong>{{ $set->label() }}</strong>
    @if ($set->books->isNotEmpty())<span>{{ str_replace(':sayi', $set->books->count(), t('set.sayi')) }}</span>@endif
    <x-fiyat :product="$set"/>
    @if ($set->stock !== App\Enums\Stock::InStock)<span class="etk"><em>{{ t("durum.{$set->stock->value}") }}</em></span>@endif
</a></li>

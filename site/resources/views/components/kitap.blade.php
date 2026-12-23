{{-- Rafta duran kitap. ayrac: durumu ve serideki sırası kitabın arasından çıkan kumaş ayraçlarda yazar; isaret: elle yazılan tek ayraç ("bu kitap") --}}
@props(['book', 'language' => null, 'no' => null, 'lazy' => true, 'transition' => true, 'ages' => false, 'yer' => null, 'ayrac' => false, 'isaret' => null])
@php
    $edition = $book->edition($language);
    $tones = $book->tones($edition);
    $front = $edition->front;
    $ratio = $front?->height ? max(.45, min(1.6, $front->width / $front->height)) : .75;
    $params = ['slug' => $book->slug] + ($language && $edition->id !== $book->edition()->id ? ['baski' => $edition->id] : []);
    $title = $edition->title && $language ? $edition->title : $book->label();
    $late = $edition->stock !== App\Enums\Stock::InStock;
    $ribbons = array_filter($ayrac ? ['sira' => $book->seriesLabel(), $edition->stock->slug() => $late ? t("durum.{$edition->stock->value}") : null] : ['simdi' => $isaret]);
    $inside = $edition->relationLoaded('firstPage'); // yalnız kitaplar sayfasındaki raflarda kapak aralanır
    $peek = $inside && $edition->preview_enabled ? $edition->firstPage : null;
@endphp
<li @class(['simdi' => $isaret]) @if ($yer) style="{{ $yer }}" @endif @if ($ages) data-yas="{{ $book->ageGroups->pluck('id')->join(' ') }}" @endif><a href="{{ lroute('books.show', $params) }}" @if ($isaret) aria-current="page" @endif style="--sirt:{{ $tones[4] }};--ton:{{ $tones[3] }};--or:{{ round($ratio, 4) }}">
    <span class="k3" @if ($transition) style="view-transition-name:k-{{ $book->id }}" @endif><span class="govde"><span class="on"><x-kapak :edition="$edition" :title="$title" :lazy="$lazy"/></span><span class="sirt" aria-hidden="true">@if ($edition->spine)<img src="{{ App\Support\MediaStore::spine($edition->spine) }}" alt="" width="{{ $edition->spine->width }}" height="{{ $edition->spine->height }}" @if ($lazy) loading="lazy" @endif decoding="async">@else<i>{{ $title }}</i>@endif</span><span class="kenar"></span><span class="ustk"></span>@if ($inside)<span class="ic" aria-hidden="true" @if ($peek) data-ic="{{ $peek->url('kucuk') }}" @endif></span>@endif @if ($ribbons)<span class="sarkan">@foreach ($ribbons as $kind => $text)<b class="s-{{ $kind }}">{{ $text }}</b>@endforeach</span>@endif</span></span>
    <span class="bilgi">
        @if ($no)<span class="no">{{ str_replace(':no', $no, t('seri.kacinci')) }}</span>@endif
        <strong>{{ $title }}</strong>
        @if ($book->authors->isNotEmpty())<span>{{ $book->authors->pluck('name')->join(', ') }}</span>@endif
        <x-fiyat :product="$edition"/>
        <span class="etk">{{ $book->ageGroups->map->label()->join(', ') }}@if ($late && ! $ayrac)@if ($book->ageGroups->isNotEmpty()) · @endif<em>{{ t("durum.{$edition->stock->value}") }}</em>@endif</span>
    </span>
</a></li>

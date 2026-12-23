{{-- Rafta duran kitap --}}
@props(['book', 'language' => null, 'no' => null, 'lazy' => true, 'transition' => true, 'ages' => false, 'yer' => null])
@php
    $edition = $book->edition($language);
    $tones = $book->tones($edition);
    $front = $edition->front;
    $ratio = $front?->height ? max(.45, min(1.6, $front->width / $front->height)) : .75;
    $params = ['slug' => $book->slug] + ($language && $edition->id !== $book->edition()->id ? ['baski' => $edition->id] : []);
    $title = $edition->title && $language ? $edition->title : $book->label();
@endphp
<li @if ($transition) style="view-transition-name:k-{{ $book->id }}" @elseif ($yer) style="{{ $yer }}" @endif @if ($ages) data-yas="{{ $book->ageGroups->pluck('id')->join(' ') }}" @endif><a href="{{ lroute('books.show', $params) }}" style="--sirt:{{ $tones[4] }};--ton:{{ $tones[3] }};--or:{{ round($ratio, 4) }}">
    <span class="k3"><span class="govde"><span class="on"><x-kapak :edition="$edition" :title="$title" :lazy="$lazy"/></span><span class="sirt" aria-hidden="true"><i>{{ $title }}</i></span><span class="kenar"></span><span class="ustk"></span></span></span>
    <span class="bilgi">
        @if ($no)<span class="no">{{ str_replace(':no', $no, t('seri.kacinci')) }}</span>@endif
        <strong>{{ $title }}</strong>
        @if ($book->authors->isNotEmpty())<span>{{ $book->authors->pluck('name')->join(', ') }}</span>@endif
        <x-fiyat :product="$edition"/>
        <span class="etk">{{ $book->ageGroups->map->label()->join(', ') }}@if ($edition->stock !== App\Enums\Stock::InStock)@if ($book->ageGroups->isNotEmpty()) · @endif<em>{{ t("durum.{$edition->stock->value}") }}</em>@endif</span>
    </span>
</a></li>

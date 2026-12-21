{{-- Arama sonucundaki bir satır. Aynı biçim, yazarken açılan pencerede site.js ile kurulur --}}
@props(['item'])
@php use App\Support\Icons; @endphp
<li><a class="aramaoge" href="{{ $item['adres'] }}">
    <span @class(['ogegorsel', 'resimli' => $item['gorsel']]) @if ($item['renk']) style="--o:{{ $item['renk'] }}" @endif>@if ($item['gorsel'])<img src="{{ $item['gorsel'] }}" alt="" loading="lazy">@else{!! Icons::svg($item['ikon'] ?: 'sayfa') !!}@endif</span>
    <span class="ogeyazi"><strong>{{ $item['ad'] }}</strong>@if ($item['alt'])<small>{{ $item['alt'] }}</small>@endif</span>
    @if ($item['fiyat'])<b class="ogefiyat">{{ $item['fiyat'] }}</b>@endif
    <span class="ogeok">{!! Icons::svg('ok') !!}</span>
</a></li>

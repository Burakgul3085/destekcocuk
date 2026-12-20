@props(['b'])
<div class="topluyazi">
    <h2>{{ $b['bolum']->text('baslik') ?: $b['link']['ad'] }}</h2>
    @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
    <p class="dugmeler"><a class="dugme koyu" href="{{ $b['link']['adres'] }}">{{ $b['bolum']->text('dugme') ?: $b['link']['ad'] }}</a></p>
</div>
<x-yolda/>

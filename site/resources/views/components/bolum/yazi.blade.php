@props(['b'])
@if ($b['gorsel'])<img class="yazigorsel" src="{{ $b['gorsel']->url(1600) }}" alt="{{ $b['gorsel']->localized('alt') }}" width="{{ $b['gorsel']->width }}" height="{{ $b['gorsel']->height }}" loading="lazy">@endif
<div>
    @if ($b['bolum']->text('baslik'))<h2>{{ $b['bolum']->text('baslik') }}</h2>@endif
    @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
    @if ($b['link'])<p class="dugmeler"><a class="dugme" href="{{ $b['link']['adres'] }}" @if ($b['link']['dis']) target="_blank" rel="noopener" @endif>{{ $b['bolum']->text('dugme') ?: $b['link']['ad'] }}</a></p>@endif
</div>

{{-- Yayın grubu: kumaş ayraçlara yazılı tarihler ve yayınevlerinin logoları --}}
@props(['b'])
<section class="tbolum grup">
    <x-kesikler/>
    <x-tanitim.bas :b="$b"/>
    @if ($b['parcalar']->isNotEmpty())
        <ol class="tarihler">
            @foreach ($b['parcalar'] as $i => $p)<li style="--i:{{ $i }}" lang="{{ $p['dil'] }}">@isset($p['yil'])<b>{{ $p['yil'] }}</b>@endisset<h3>{{ $p['ad'] }}</h3>@isset($p['metin'])<p>{{ $p['metin'] }}</p>@endisset</li>@endforeach
        </ol>
    @endif
    @if ($b['markalar']->isNotEmpty())
        <ul class="tlogolar" aria-label="{{ t('menu.markalar') }}">
            @foreach ($b['markalar'] as $m)
                <li>@if ($m['adres'])<a href="{{ $m['adres'] }}" target="_blank" rel="noopener">@endif @if ($m['logo'])<img src="{{ $m['logo']->url(480) }}" alt="{{ $m['ad'] }}" width="{{ $m['logo']->width }}" height="{{ $m['logo']->height }}" loading="lazy">@else<span>{{ $m['ad'] }}</span>@endif @if ($m['adres'])</a>@endif</li>
            @endforeach
        </ul>
    @endif
</section>

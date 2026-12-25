{{-- Kesim matının üstüne bantlanmış numaralı kâğıtlar --}}
@props(['b'])
<section class="tbolum adimlar">
    <x-kesikler/>
    <x-tanitim.bas :b="$b"/>
    <ol>
        @foreach ($b['parcalar'] as $i => $p)
            <li style="--i:{{ $i }}" lang="{{ $p['dil'] }}">@isset($p['resim'])<img src="/gorsel/tanitim/{{ $p['resim'] }}.webp" alt="" width="480" height="480" loading="lazy">@endisset<div><h3><i>{{ $i + 1 }}</i>{{ $p['ad'] }}</h3>@isset($p['metin'])<p>{{ $p['metin'] }}</p>@endisset</div></li>
        @endforeach
    </ol>
</section>

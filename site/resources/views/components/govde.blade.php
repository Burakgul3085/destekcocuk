{{-- Blog yazısı ve sayfaların gövdesi (App\Support\Blocks) --}}
@props(['blocks'])
<div class="metin">
    @foreach ($blocks as $b)
        @switch($b['tur'])
            @case('metin')
                <div class="duzyazi" lang="{{ $b['dil'] }}">{!! $b['html'] !!}</div>
                @break
            @case('gorsel')
                <figure @class(['genis' => $b['genis']])><img src="{{ $b['media']->url(1600) }}" @if ($b['media']->sizes) srcset="{{ collect($b['media']->sizes)->keys()->map(fn ($w) => $b['media']->url($w)." {$w}w")->join(', ') }}" sizes="(max-width:900px) 92vw, 1000px" @endif alt="{{ $b['alt'] }}" width="{{ $b['media']->width }}" height="{{ $b['media']->height }}" loading="lazy">@if ($b['yazi'])<figcaption>{{ $b['yazi'] }}</figcaption>@endif</figure>
                @break
            @case('alinti')
                <blockquote @class(['alinti', 'uzunsoz' => mb_strlen($b['soz']) > 140]) lang="{{ $b['dil'] }}"><p>{!! nl2br(e($b['soz'])) !!}</p>@if ($b['kim'])<footer>{{ $b['kim'] }}</footer>@endif</blockquote>
                @break
            @case('kitap')
                <ul class="kitaplar yazikitap">@foreach ($b['books'] as $book)<x-kitap :book="$book"/>@endforeach</ul>
                @break
            @case('form')
                <x-form :form="$b['form']"/>
                @break
            @case('kapakcik')
                <x-tanitim.kapakcik :b="$b" :no="$loop->index"/>
                @break
            @case('adim')
                <x-tanitim.adim :b="$b"/>
                @break
            @case('sayi')
                <x-tanitim.sayi :b="$b"/>
                @break
            @case('grup')
                <x-tanitim.grup :b="$b"/>
                @break
            @case('dugmeler')
                <p class="dugmeler">@foreach ($b['liste'] as $i => $d)<a @class(['dugme', 'koyu' => $i % 2]) href="{{ $d['link']['adres'] }}" @if ($d['link']['dis']) target="_blank" rel="noopener" @endif>{{ $d['yazi'] }}</a>@endforeach</p>
                @break
            @case('dugme')
                <p><a class="dugme" href="{{ $b['link']['adres'] }}" @if ($b['link']['dis']) target="_blank" rel="noopener" @endif>{{ $b['yazi'] }}</a></p>
                @break
        @endswitch
    @endforeach
</div>

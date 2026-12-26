{{-- Şimdiki resim; çizginin açık kalmış olabileceği yerler işaretli --}}
@php
    $r = $getRecord();
    $longest = max(1, $r->width, $r->height);
    [$w, $h] = [2048 * $r->width / $longest, 2048 * $r->height / $longest];
@endphp
<div class="boyamaresmi">
    @vite('resources/css/panel.css')
    <figure>
        <span class="boyamakagit" style="aspect-ratio:{{ $r->width }}/{{ $r->height }}">
            <img src="{{ $r->url() }}" alt="{{ $r->activityTitle() }}">
            @foreach ($r->gaps ?? [] as [$x, $y])<i style="left:{{ round($x / $w * 100, 2) }}%;top:{{ round($y / $h * 100, 2) }}%"></i>@endforeach
        </span>
        <figcaption>Çizgi resmi</figcaption>
    </figure>
    @if ($r->has_sample)<figure><span class="boyamakagit" style="aspect-ratio:{{ $r->width }}/{{ $r->height }}"><img src="{{ $r->url('kucuk-renkli') }}" alt=""></span><figcaption>Boyalı örnek</figcaption></figure>@endif
    <div>
        <p><strong>{{ count($r->areas) }}</strong> ayrı alan boyanabiliyor.</p>
        @if ($r->gaps)
            <p>Kırmızı halkalı yerlerde çizgi açık kalmış olabilir. Öyleyse çocuk bir yere dokununca boya yandaki alana da geçer. Resminizde o çizgiyi kapatıp yeniden yükleyin. Çizgi zaten böyleyse bir şey yapmanız gerekmez.</p>
        @else
            <p>Çizgilerde açık kalmış yer görünmüyor.</p>
        @endif
        <p>{{ $r->has_sample ? '“Sayılarla boyama” bu resimde açık.' : 'Boyalı örnek yüklerseniz “Sayılarla boyama” da açılır.' }}</p>
    </div>
</div>

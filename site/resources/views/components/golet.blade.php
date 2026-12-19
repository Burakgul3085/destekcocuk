{{-- Kâğıt katmanlı gölet: açılış öncesi sayfa ve hata sayfaları --}}
@props(['gece' => false])
<section @class(['golet', 'gece' => $gece])>
    <div class="gok" aria-hidden="true">
        <img class="isik" src="{{ asset($gece ? 'gorsel/ay.webp' : 'gorsel/gunes.webp') }}" alt="" width="300" height="300">
        <img class="bulut b1" src="{{ asset($gece ? 'gorsel/gecebulut.webp' : 'gorsel/bulut2.webp') }}" alt="" width="420" height="220">
        <img class="bulut b2" src="{{ asset($gece ? 'gorsel/gecebulut.webp' : 'gorsel/bulut1.webp') }}" alt="" width="420" height="220">
    </div>
    <div class="soz">{{ $slot }}</div>
    <div class="su" aria-hidden="true">
        <i class="dalga d1"></i>
        <img class="ordek" src="{{ asset('gorsel/ordek.webp') }}" alt="" width="520" height="440">
        <i class="dalga d2"></i>
        <i class="dalga d3"></i>
    </div>
</section>

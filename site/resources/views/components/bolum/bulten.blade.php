@props(['b'])
<div class="bultenyazi">
    <h2>{{ $b['bolum']->text('baslik') ?: t('menu.newsletter') }}</h2>
    @if ($b['bolum']->text('metin'))<p class="bolumyazi">{!! nl2br(e($b['bolum']->text('metin'))) !!}</p>@endif
    <x-uyelik/>
</div>
<div class="deniz" aria-hidden="true"><img class="sise" src="/gorsel/sahne/sise.webp" alt="" width="520" height="371" loading="lazy"></div>

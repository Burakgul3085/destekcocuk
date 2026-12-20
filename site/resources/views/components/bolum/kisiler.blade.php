@props(['b'])
<img class="susay" src="/gorsel/ay.webp" alt="" width="520" height="520" loading="lazy">
<h2>{{ $b['bolum']->text('baslik') ?: t('menu.people') }}</h2>
@if ($b['bolum']->text('metin'))<p class="bolumyazi">{{ $b['bolum']->text('metin') }}</p>@endif
<x-apartman :people="$b['people']"/>
<p class="evlink"><a class="dugme" href="{{ lroute('people.index') }}">{{ t('ana.tum_kisiler') }}</a></p>

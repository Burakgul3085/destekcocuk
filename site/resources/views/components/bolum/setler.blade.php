@props(['b'])
<div class="blogbas"><h2>{{ $b['bolum']->text('baslik') ?: t('menu.sets') }}</h2><a class="metinlink" href="{{ lroute('sets.index') }}">{{ t('ana.tum_setler') }}</a></div>
@if ($b['bolum']->text('metin'))<p class="bolumyazi">{{ $b['bolum']->text('metin') }}</p>@endif
<ul>@foreach ($b['sets'] as $set)<x-set-karti :set="$set"/>@endforeach</ul>

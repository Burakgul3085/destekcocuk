@props(['b'])
@php($s = $b['series'])
<div class="seriyazi">
    <h2>{{ $b['bolum']->text('baslik') ?: $s->name }}</h2>
    @if ($text = $b['bolum']->text('metin') ?: $s->localized('description'))<p>{{ Str::limit($text, 260) }}</p>@endif
    <p class="dugmeler"><a class="dugme" href="{{ lroute('series.show', $s->slug) }}">{{ $b['bolum']->text('dugme') ?: str_replace(':sayi', $s->books->count(), t($s->books->count() === 1 ? 'seri.bir' : 'seri.incele')) }}</a></p>
</div>
<x-yelpaze :books="$s->books"/>

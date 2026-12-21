{{-- Sosyal medya hesapları ikonlarıyla. Panelde "Sosyal medya ve markalar" ekranından --}}
@props(['links'])
@php use App\Support\Icons; @endphp
<ul {{ $attributes->class('sosyalikon') }}>
    @foreach ($links as $s)
        <li><a href="{{ $s['adres'] }}" target="_blank" rel="noopener" data-tur="{{ $s['tur'] }}" aria-label="{{ $s['ad'] }}" title="{{ $s['ad'] }}">{!! Icons::svg($s['tur']) !!}</a></li>
    @endforeach
</ul>

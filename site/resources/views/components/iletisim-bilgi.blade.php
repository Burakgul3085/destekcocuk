{{-- Telefon, e-posta ve WhatsApp kartları. Girilmeyen bilgi görünmez --}}
@props(['info'])
@php use App\Support\Icons; @endphp
@if ($info['telefonlar'] || $info['epostalar'] || $info['whatsapp'])
    <ul class="ikartlar">
        @foreach ($info['telefonlar'] as $p)
            <li><a class="ikart" href="{{ $p['adres'] }}"><span class="ikon">{!! Icons::svg('telefon') !!}</span><span><small>{{ $p['ad'] ?: t('iletisim.telefon') }}</small><b>{{ $p['no'] }}</b></span></a></li>
        @endforeach
        @foreach ($info['epostalar'] as $e)
            <li><a class="ikart" href="mailto:{{ $e['adres'] }}"><span class="ikon">{!! Icons::svg('eposta') !!}</span><span><small>{{ $e['ad'] ?: t('iletisim.eposta') }}</small><b>{!! str_replace('@', '<wbr>@', e($e['adres'])) !!}</b></span></a></li>
        @endforeach
        @if ($info['whatsapp'])
            <li><a class="ikart wp" href="{{ $info['whatsapp'] }}" target="_blank" rel="noopener"><span class="ikon">{!! Icons::svg('whatsapp') !!}</span><span><small>WhatsApp</small><b>{{ t('iletisim.whatsapp') }}</b></span></a></li>
        @endif
    </ul>
@endif

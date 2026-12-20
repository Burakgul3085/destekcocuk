{{-- Girilmeyen bilgi görünmez --}}
@props(['info', 'short' => false])
@if (collect($info)->contains(fn ($v) => filled($v)))
    <dl class="bilgikart">
        @if ($info['telefonlar'])<div><dt>{{ t('iletisim.telefon') }}</dt>@foreach ($info['telefonlar'] as $p)<dd><a href="{{ $p['adres'] }}">{{ $p['no'] }}</a>@if ($p['ad'])<span>{{ $p['ad'] }}</span>@endif</dd>@endforeach</div>@endif
        @if ($info['epostalar'])<div><dt>{{ t('iletisim.eposta') }}</dt>@foreach ($info['epostalar'] as $e)<dd><a href="mailto:{{ $e['adres'] }}">{!! str_replace('@', '<wbr>@', e($e['adres'])) !!}</a>@if ($e['ad'])<span>{{ $e['ad'] }}</span>@endif</dd>@endforeach</div>@endif
        @if (! $short)
            @foreach ($info['adresler'] as $a)<div><dt>{{ $a['ad'] ?: t('iletisim.adres') }}</dt><dd>{!! nl2br(e($a['adres'])) !!}</dd><dd><a class="metinlink" href="{{ $a['harita'] }}" target="_blank" rel="noopener">{{ t('iletisim.harita') }}</a></dd></div>@endforeach
            @if ($info['saatler'])<div><dt>{{ t('iletisim.saat') }}</dt><dd>{!! nl2br(e($info['saatler'])) !!}</dd></div>@endif
        @endif
    </dl>
    @if ($info['whatsapp'])<p class="dugmeler"><a class="dugme wp" href="{{ $info['whatsapp'] }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.700 13.600L3 21l4.500-1.200A9 9 0 1 0 12 3z"/><path d="M8.700 8.200c-.6 2.800 3.600 7.200 6.600 6.800 1-.2 1.500-1 1.300-1.800l-1.900-.9-1 1c-1.300-.5-2.300-1.600-2.800-2.800l1-1-.8-1.900c-.9-.3-2 .1-2.400.6z"/></svg>{{ t('iletisim.whatsapp') }}</a></p>@endif
@endif

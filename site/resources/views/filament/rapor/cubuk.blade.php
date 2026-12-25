{{-- Yatay çubuklar, çoktan aza. $rows: ad, sayi, pay · istenirse kapak, alt --}}
@php($most = max(1, $rows->max('sayi')))
@if ($rows->isEmpty())
    <p class="rp-bos">{{ $empty }}</p>
@else
    <ol class="rp-cubuk">
        @foreach ($rows as $r)
            <li @class(['kapakli' => array_key_exists('kapak', $r)])>
                @if (array_key_exists('kapak', $r))<span class="rp-kapak">@if ($r['kapak'])<img src="{{ $r['kapak'] }}" alt="" loading="lazy">@endif</span>@endif
                <span class="rp-ad">{{ $r['ad'] }}@if (! empty($r['alt']))<small>{{ $r['alt'] }}</small>@endif</span>
                <b>{{ number_format($r['sayi'], 0, ',', '.') }}</b><em>%{{ number_format($r['pay'], 0, ',', '.') }}</em>
                <i><u style="width:{{ round($r['sayi'] / $most * 100, 2) }}%"></u></i>
            </li>
        @endforeach
    </ol>
@endif

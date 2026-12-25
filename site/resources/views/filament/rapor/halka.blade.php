{{-- Halka (pasta) grafiği. $rows: ad, sayi, pay · $colors: ad => renk sırası (ad hep aynı renkte kalsın) · $empty: veri yokken yazılacak · $unit: ortadaki söz --}}
@php
    $free = array_values(array_diff([1, 2, 3, 4, 5], $rows->map(fn ($r) => $colors[$r['ad']] ?? null)->filter()->all()));
    $rows = $rows->map(function ($r) use (&$free, $colors) {
        return $r + ['renk' => $r['ad'] === 'Diğer' ? 0 : ($colors[$r['ad']] ?? array_shift($free) ?? 0)];
    });
    $total = $rows->sum('sayi');
    $start = 0;
    $gap = $rows->count() > 1 ? 1 : 0;
@endphp
@if ($rows->isEmpty())
    <p class="rp-bos">{{ $empty }}</p>
@else
    <div class="rp-halka" x-data="{ i: null }" wire:key="halka-{{ md5($rows->toJson()) }}">
        <div class="rp-daire">
            <svg viewBox="0 0 120 120" role="img" aria-label="{{ $rows->map(fn ($r) => $r['ad'].' yüzde '.number_format($r['pay'], 0, ',', '.'))->join(', ') }}">
                @foreach ($rows as $i => $r)
                    @php($part = $r['sayi'] / $total * 100)
                    <circle cx="60" cy="60" r="47" pathLength="100" data-renk="{{ $r['renk'] }}" stroke-dasharray="{{ max(.6, round($part - $gap, 3)) }} 100" stroke-dashoffset="{{ round(-$start, 3) }}" x-bind:class="i !== null && i !== {{ $i }} && 'soluk'" x-on:mouseenter="i = {{ $i }}" x-on:mouseleave="i = null"/>
                    @php($start += $part)
                @endforeach
            </svg>
            <p aria-hidden="true">
                <span x-show="i === null"><b>{{ number_format($total, 0, ',', '.') }}</b>{{ $unit ?? 'tıklama' }}</span>
                @foreach ($rows as $i => $r)<span x-show="i === {{ $i }}" x-cloak><b>%{{ number_format($r['pay'], 0, ',', '.') }}</b>{{ $r['ad'] }}</span>@endforeach
            </p>
        </div>
        <ul>
            @foreach ($rows as $i => $r)<li x-on:mouseenter="i = {{ $i }}" x-on:mouseleave="i = null" x-bind:class="i !== null && i !== {{ $i }} && 'soluk'"><i data-renk="{{ $r['renk'] }}"></i><span>{{ $r['ad'] }}</span><b>{{ number_format($r['sayi'], 0, ',', '.') }}</b><em>%{{ number_format($r['pay'], 0, ',', '.') }}</em></li>@endforeach
        </ul>
    </div>
@endif

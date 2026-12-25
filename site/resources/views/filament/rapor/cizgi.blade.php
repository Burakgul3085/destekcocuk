{{-- Alanlı çizgi grafiği. $series ve $before: ad, kisa, sayi (aynı sırada; $before olmayabilir) · $unit · $label: ekran okuyucu için --}}
@php
    $number = fn ($n) => number_format($n, 0, ',', '.');
    $before ??= null;
    $top = max(1, $series->max('sayi'), $before?->max('sayi') ?? 0);
    $round = 10 ** floor(log10(max(1, $top / 4)));
    $step = (int) ceil(collect([1, 2, 5, 10])->map(fn ($m) => $m * $round)->first(fn ($s) => $s >= $top / 4));
    $count = $series->count();
    $x = fn ($i) => $count > 1 ? round($i / ($count - 1) * 1000, 2) : 500;
    $y = fn ($n) => round(300 - $n / ($step * 4) * 300, 2);
    $path = fn ($rows) => $rows->values()->map(fn ($s, $i) => ($i ? 'L' : 'M').$x($i).' '.$y($s['sayi']))->join('');
    $every = max(1, (int) ceil($count / 7));
    $data = $series->values()->map(fn ($s, $i) => [$s['ad'], $number($s['sayi']), isset($before[$i]) ? $number($before[$i]['sayi']) : null, $x($i) / 10, $y($s['sayi']) / 3]);
@endphp
<div class="rp-cizgi" role="img" tabindex="0" aria-label="{{ $label }}. Sayılar altındaki tabloda." wire:key="cizgi-{{ md5($data->toJson().$label) }}"
    x-data="{ i: null, d: @js($data), git(e) { const r = $refs.alan.getBoundingClientRect(); this.i = Math.max(0, Math.min(this.d.length - 1, Math.round((e.clientX - r.left) / r.width * (this.d.length - 1)))) }, yan(k) { this.i = Math.max(0, Math.min(this.d.length - 1, (this.i ?? (k > 0 ? -1 : this.d.length)) + k)) } }"
    x-on:pointermove="git($event)" x-on:pointerdown="git($event)" x-on:pointerleave="i = null" x-on:blur="i = null" x-on:keydown.right.prevent="yan(1)" x-on:keydown.left.prevent="yan(-1)">
    <div class="rp-alan" x-ref="alan">
        @foreach (range(0, 4) as $line)<div class="rp-izgara" style="bottom:{{ $line * 25 }}%"><span>{{ $number($line * $step) }}</span></div>@endforeach
        <svg viewBox="0 0 1000 300" preserveAspectRatio="none" aria-hidden="true">
            @if ($count > 1)<path class="rp-dolgu" d="{{ $path($series) }}L1000 300L0 300Z"/>@endif
            @if ($before)<path class="rp-once" d="{{ $path($before) }}"/>@endif
            <path class="rp-simdi" d="{{ $path($series) }}"/>
        </svg>
        @if ($count === 1)<b class="rp-nokta" style="left:50%;top:{{ $y($series->first()['sayi']) / 3 }}%"></b>@endif
        <template x-if="i !== null"><div><i class="rp-imlec" x-bind:style="`left:${d[i][3]}%`"></i><b class="rp-nokta" x-bind:style="`left:${d[i][3]}%;top:${d[i][4]}%`"></b></div></template>
        <div class="dc-ipucu" x-show="i !== null" x-cloak x-bind:style="`left:${Math.min(86, Math.max(14, d[i ?? 0][3]))}%;top:0`"><b x-text="d[i ?? 0][1] + ' {{ $unit }}'"></b><span x-text="d[i ?? 0][0]"></span>@if ($before)<span x-show="d[i ?? 0][2] !== null" x-text="'Önceki dönemde ' + d[i ?? 0][2]"></span>@endif</div>
        <div class="rp-eksen" aria-hidden="true">@foreach ($series->values() as $i => $s)@if ($i % $every === 0 && ($i === 0 || $count - 1 - $i >= $every / 2 || $i === $count - 1))<span style="left:{{ $x($i) / 10 }}%">{{ $s['kisa'] }}</span>@endif @endforeach</div>
    </div>
</div>

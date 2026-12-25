{{-- İşlem günlüğünün başı: son 30 günde kim ne kadar iş yaptı. Kişiye dokununca liste ona göre süzülür. --}}
@php use App\Support\ActivityReader; @endphp
<div class="gl-ozet">
    @vite('resources/css/panel.css')
    <p class="gl-baslik">Son {{ ActivityReader::SUMMARY_DAYS }} günde kim ne yaptı?</p>
    @if ($people->isEmpty())
        <p class="gl-not">Bu sürede bir işlem yapılmamış.</p>
    @else
        <ul>
            @foreach ($people as $p)
                @php $b = ActivityReader::badge($p['ad']); @endphp
                <li>
                    <button type="button" wire:click="choosePerson(@js($p['kim']))" aria-pressed="{{ $chosen === $p['kim'] ? 'true' : 'false' }}">
                        <span class="gl-kim" data-ton="{{ $b['ton'] }}" aria-hidden="true">{{ $b['harf'] }}</span>
                        <span class="gl-ad"><b>{{ $p['ad'] }}</b><small>{{ $p['yetki'] }}</small></span>
                        <span class="gl-sayi"><span><b>{{ $p['ekleme'] }}</b> ekleme</span><span><b>{{ $p['degisiklik'] }}</b> değişiklik</span><span><b>{{ $p['silme'] }}</b> silme</span></span>
                        <small class="gl-son">Son işlem: {{ $p['son'] }}</small>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>

{{-- Kapakçıklı sayfa: kapak kaldırılınca altından yazı ve gerçek bir kitap çıkar (resources/js/tanitim.js). Kod çalışmazsa hepsi açık durur --}}
@props(['b', 'no'])
@php $tones = ['#1F8A84', '#1D4E89', '#7A5BC7', '#DB5230', '#C93F70', '#3A8354', '#A8571A', '#4F5BD5']; @endphp
<section class="tbolum kapakciklar">
    <x-kesikler/>
    <x-tanitim.bas :b="$b"/>
    <ul>
        @foreach ($b['parcalar'] as $i => $p)
            <li style="--c:{{ $tones[$i % 8] }};--i:{{ $i }}" lang="{{ $p['dil'] }}">
                <div class="kcic" id="kc-{{ $no }}-{{ $i }}">
                    <h3>{{ $p['ad'] }}</h3>
                    @isset($p['metin'])<p>{{ $p['metin'] }}</p>@endisset
                    @isset($p['kitap'])<a href="{{ lroute('books.show', $p['kitap']->slug) }}"><span class="kckitap" style="--ton:{{ $p['kitap']->tones()[3] }}"><x-kapak :edition="$p['kitap']->edition()" :title="$p['kitap']->label()"/></span><span><b>{{ $p['kitap']->label() }}</b><small lang="{{ app()->getLocale() }}">{{ t('tanitim.incele') }}</small></span></a>@endisset
                </div>
                <button type="button" class="kckapak jsli" aria-expanded="false" aria-controls="kc-{{ $no }}-{{ $i }}"><span class="kcon">@isset($p['resim'])<img src="/gorsel/tanitim/{{ $p['resim'] }}.webp" alt="" width="480" height="480" loading="lazy">@endisset<b>{{ $p['ad'] }}</b></span><span class="kcarka" aria-hidden="true"></span><span class="gizli" lang="{{ app()->getLocale() }}">{{ t('tanitim.ac') }}</span></button>
            </li>
        @endforeach
    </ul>
</section>

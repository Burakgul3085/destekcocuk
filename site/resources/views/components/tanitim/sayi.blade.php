{{-- Üst üste kitaplar: her sırtta bir sayı --}}
@props(['b'])
@php $tones = ['#E4572E', '#FFB900', '#2FA7A0', '#5B4AA8', '#F28AA9', '#3E8E5A']; @endphp
<section class="tbolum sayilar">
    <x-kesikler/>
    <x-tanitim.bas :b="$b"/>
    <ul style="--n:{{ $b['parcalar']->count() }}">
        @foreach ($b['parcalar'] as $i => $p)
            <li style="--c:{{ $tones[$i] }};--u:{{ App\Support\Theme::textOn($tones[$i]) }};--g:{{ [94, 82, 100, 88, 96, 80][$i] }}%;--k:{{ [2, 9, 0, 7, 3, 11][$i] }}%;--i:{{ $i }}" lang="{{ $p['dil'] }}"><b>{{ $p['sayi'] }}</b><span>{{ $p['ad'] }}</span></li>
        @endforeach
    </ul>
</section>

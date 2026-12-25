{{-- Tanıtım bölümlerinin başlığı --}}
@props(['b'])
<div class="tbas" lang="{{ $b['dil'] }}">@if ($b['baslik'])<h2>{{ $b['baslik'] }}</h2>@endif @if ($b['metin'])<p>{!! nl2br(e($b['metin'])) !!}</p>@endif</div>

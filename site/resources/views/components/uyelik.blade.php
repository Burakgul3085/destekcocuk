{{-- Bülten üyelik formu: ana sayfa bölümü ve bülten sayfası. letter: kayıt alınınca formun yerine "mektubunuz yola çıktı" yazısı gelir --}}
@props(['letter' => false])
@php
    $state = match (request()->query('form')) { 'alindi-bulten' => 'alindi', 'hata-bulten' => 'hata', default => null };
    $privacy = App\Support\Contact::privacyUrl();
@endphp
<div class="uyelik" id="form-bulten">
    <form method="post" action="{{ lroute('newsletter.store') }}" data-gidiyor="{{ t('form.gidiyor') }}" data-hata="{{ t('form.hata') }}">
        <label class="gizli" for="bulten-eposta">{{ t('bulten.eposta') }}</label>
        <div class="uyeliksatir"><input id="bulten-eposta" type="email" name="eposta" required maxlength="190" autocomplete="email" placeholder="{{ t('bulten.eposta') }}" value="{{ $state === 'hata' ? old('eposta') : '' }}"><button class="dugme">{{ t('bulten.gonder') }}</button></div>
        <p class="tuzak" aria-hidden="true"><label for="bulten-site">Site</label><input id="bulten-site" name="site" tabindex="-1" autocomplete="off"></p>
        <label class="onay"><input type="checkbox" name="izin" value="1" required><span>{{ t('bulten.izin') }}@if ($privacy) <a href="{{ $privacy }}" target="_blank" rel="noopener">{{ t('form.aydinlatma') }}</a>@endif</span></label>
        <p class="cevap" role="status" @if (! $state) hidden @endif @if ($state === 'hata') data-hatali @endif>@if ($state === 'alindi'){{ t('bulten.alindi') }}@elseif ($state){{ session('form_hata', t('form.hata')) }}@endif</p>
    </form>
    @if ($letter)
        <div class="tesekkur" role="status" tabindex="-1" hidden><strong>{{ t('sise.yolda') }}</strong><p></p><a class="kucuk" href="#form-bulten" data-yeni>{{ t('sise.tekrar') }}</a></div>
    @endif
</div>

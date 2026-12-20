{{-- Üyelik sayfası; e-postadaki onay ve çıkış bağlantıları da burada açılır --}}
@php
    use App\Support\Settings;
    $write = fn (string $key) => str_replace(':eposta', $subscriber->email ?? '', t($key));
    $title = match ($adim) { 'form' => Settings::text('newsletter.title') ?: t('menu.newsletter'), 'onay' => t('bulten.onay_baslik'), 'uye' => t('bulten.uye_baslik'), 'cikis' => t('bulten.cikis_baslik'), 'ciktiniz' => t('bulten.ciktiniz_baslik') };
    $text = match ($adim) { 'form' => Settings::text('newsletter.text'), 'onay' => $write('bulten.onay_metin'), 'uye' => t('bulten.uye_metin'), 'cikis' => $write('bulten.cikis_metin'), 'ciktiniz' => t('bulten.ciktiniz_metin') };
@endphp
<x-site :title="$title" :description="$adim === 'form' ? $text : null" class="bultensayfa" :index="$adim === 'form'">
    <section class="bulten" style="--r:{{ App\Support\Theme::color('sea') }};--ru:{{ App\Support\Theme::textOn(App\Support\Theme::color('sea')) }}">
        <div class="bultenyazi">
            <h1>{{ $title }}</h1>
            <p class="bolumyazi">{!! nl2br(e($text)) !!}</p>
            @if ($adim === 'form')
                <x-uyelik/>
            @elseif (in_array($adim, ['onay', 'cikis'], true))
                <form method="post" action="{{ lroute($adim === 'onay' ? 'newsletter.confirm' : 'newsletter.leave', $subscriber->token) }}"><button class="dugme">{{ t("bulten.{$adim}_dugme") }}</button></form>
            @else
                <p class="dugmeler"><a class="dugme" href="{{ lroute('home') }}">{{ t('genel.anasayfa') }}</a></p>
            @endif
        </div>
        <div class="deniz" aria-hidden="true"><img class="sise" src="/gorsel/sahne/sise.webp" alt="" width="520" height="371"></div>
    </section>
</x-site>

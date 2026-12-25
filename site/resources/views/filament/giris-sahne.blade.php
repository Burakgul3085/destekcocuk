{{-- Panel girişinin yanındaki yaşayan kitaplar (resources/js/giris.js). Yalnız süstür: form onsuz da aynı çalışır. --}}
<div class="girissahne" data-giris aria-hidden="true">
    <div class="girisyazi">
        <p>Destek Çocuk yönetim paneli</p>
        <p class="girissoz" data-bekle="Hoş geldiniz, raflar sizi bekliyor." data-kapa="Şifrenizi yazın, bakmıyoruz." data-arka="Arkamızı döndük!" data-yanlis="Olmadı, bir daha deneyin." data-dogru="Buyurun, içeri!">Hoş geldiniz, raflar sizi bekliyor.</p>
    </div>
    <div class="girispencere">
        <img class="isik gunduz" src="{{ asset('gorsel/gunes.webp') }}" alt=""><img class="isik gece" src="{{ asset('gorsel/ay.webp') }}" alt="" loading="lazy">
        <img class="b1 gunduz" src="{{ asset('gorsel/bulut1.webp') }}" alt=""><img class="b2 gunduz" src="{{ asset('gorsel/bulut2.webp') }}" alt=""><img class="b1 gece" src="{{ asset('gorsel/gecebulut.webp') }}" alt="" loading="lazy">
    </div>
    <div class="girisraf">
        <img src="{{ asset('gorsel/giris/kitaplar.webp') }}" alt="" width="1200" height="800">
        <canvas></canvas>
    </div>
</div>
@vite(['resources/css/giris.css', 'resources/js/giris.js'])

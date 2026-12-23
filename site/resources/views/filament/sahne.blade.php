@php
    use App\Support\Settings;
    use App\Support\Theme;
    $ayar = $this->settings();
@endphp
<x-filament-panels::page>
    @vite([...Theme::fontSheets(true), 'resources/css/panel.css', 'resources/js/panel-sahne.js'])
    <style>:root{--baslik:'{{ Theme::HEADING_FONTS[Settings::get('theme.heading_font')] ?? 'Grandstander' }} Variable',sans-serif}</style>
    <div class="dc">
        <div wire:ignore>
            <script type="application/json" id="sahne-ayar">{!! Js::encode($ayar) !!}</script>
            <div class="sd" x-data="sahneAraci" x-on:beforeunload.window="birak($event)" x-on:keydown.window="tus($event)">
                <div class="sd-ust">
                    <div class="sd-sayfalar" role="group" aria-label="Sahnenin sayfaları">
                        <template x-for="(s, i) in veri.sayfalar" x-bind:key="s.id"><button type="button" x-bind:aria-pressed="(i === no).toString()" x-on:click="git(i)"><span x-text="s.ad.tr || 'Adsız'"></span><em x-show="s.gizli">gizli</em></button></template>
                        <button type="button" class="sd-ekle" x-on:click="sayfaEkle()" x-bind:disabled="veri.sayfalar.length >= ayar.enCok.sayfa">+ Sayfa ekle</button>
                    </div>
                    <div class="sd-kaydet">
                        <button type="button" class="sd-dugme" x-on:click="geriAl()" x-bind:disabled="!gecmis.length || mesgul">Geri al</button>
                        <x-filament::button x-on:click="kaydet()" x-bind:disabled="mesgul || !degisik"><span x-text="mesgul ? durum : (degisik ? 'Kaydet' : 'Kaydedildi')"></span></x-filament::button>
                    </div>
                </div>
                <p class="sd-hata" role="alert" x-show="hata" x-text="hata"></p>

                <div class="sd-iki">
                    <div class="sd-sol">
                        <div class="sd-ekran" x-ref="ekran" x-bind:class="{ 'sd-koyu': sayfa.koyu, 'sd-dik': telefon }">
                            <div class="sd-tuval" x-ref="tuval" tabindex="0" aria-label="Sahnenin önizlemesi. Parçayı tıklayıp sürükleyin; ok tuşları ince ayar yapar."></div>
                            <div class="sd-yazi" aria-hidden="true"><b x-text="sayfa.baslik.tr"></b><span x-show="sayfa.metin.tr" x-text="sayfa.metin.tr"></span>
                                <p><template x-for="d in sayfa.dugmeler"><i x-bind:class="d.stil === 'acik' && 'acik'" x-text="d.yazi.tr || hedefAdi(d.hedef, d.adres)"></i></template><template x-for="y in (sayfa.yaslar ? ayar.yaslar : [])"><i x-text="y"></i></template></p></div>
                            <div class="sd-cerceve" x-ref="cerceve" hidden></div>
                            <p class="sd-bekle" x-show="!hazir" x-text="sorun || 'Sahne yükleniyor'"></p>
                        </div>
                        <div class="sd-alt">
                            <label class="dc-anahtar"><input type="checkbox" x-model="hareket"> Hareketi oynat</label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="telefon"> Telefondaki görünüm</label>
                            <p>Parçayı sürükleyin. Yerdekiler ileri geri, havadakiler yukarı aşağı gider.</p>
                        </div>
                    </div>

                    <div class="sd-sag">
                        <div class="sd-sekme" role="group" aria-label="Ne düzenlensin?"><template x-for="[k, ad] in [['parca', 'Parçalar'], ['yazi', 'Yazılar'], ['renk', 'Renkler'], ['genel', 'Genel']]"><button type="button" x-bind:aria-pressed="(sekme === k).toString()" x-on:click="sekme = k" x-text="ad"></button></template></div>

                        <section x-show="sekme === 'parca'">
                            <template x-if="ekliyor"><div class="sd-kutu">
                                <div class="sd-bas"><h3 x-text="ekliyor === 'degistir' ? 'Yeni görseli seçin' : 'Eklenecek parçayı seçin'"></h3><button type="button" class="sd-dugme" x-on:click="ekliyor = null">Vazgeç</button></div>
                                <div class="sd-sec2" x-show="ekliyor !== 'degistir'"><label><input type="radio" value="parcalar" x-model="ekliyor"> Kitabın üstüne</label><label><input type="radio" value="cevre" x-model="ekliyor"> Çevresine</label></div>
                                <label class="sd-dugme sd-yukle">Bilgisayardan yükle<input type="file" class="dc-gizli" accept="image/png,image/webp,image/avif,image/svg+xml" x-on:change="resimYukle($event, (g) => parcaSec(g))"></label>
                                <p class="sd-not">Kendi çiziminiz saydam zeminli PNG ya da WebP olmalı.</p>
                                <template x-for="[grup, liste] in gruplar(false)" x-bind:key="grup"><div><h4 x-text="grup"></h4><ul class="sd-resimler"><template x-for="[g, r] in liste" x-bind:key="g"><li><button type="button" x-on:click="parcaSec(g)" x-bind:title="r.ad"><img x-bind:src="r.u" x-bind:alt="r.ad" loading="lazy"></button></li></template></ul></div></template>
                            </div></template>

                            <template x-if="!ekliyor && secili && secili.tur !== 'ordek' && parca"><div class="sd-kutu">
                                <div class="sd-bas"><h3 x-text="gorselAdi(parca.g)"></h3><button type="button" class="sd-dugme" x-on:click="secili = null">Listeye dön</button></div>
                                <p class="sd-islem"><button type="button" class="sd-dugme" x-on:click="ekliyor = 'degistir'">Görseli değiştir</button><button type="button" class="sd-dugme" x-on:click="cogalt()">Çoğalt</button><button type="button" class="sd-dugme sd-sil" x-on:click="parcaSil()">Sil</button></p>
                                <template x-for="a in ayarlar()" x-bind:key="a.k"><label class="sd-kaydir"><span><span x-text="a.ad"></span><output x-text="goster(parca[a.k])"></output></span><input type="range" x-bind:min="a.min" x-bind:max="a.max" x-bind:step="a.adim" x-bind:value="parca[a.k] || 0" x-on:input="ayarla(a, +$event.target.value)"></label></template>
                                <label class="dc-anahtar"><input type="checkbox" x-model="parca.flip"> Sağa sola çevir</label>
                                <label class="dc-anahtar" x-show="secili.tur === 'parcalar'"><input type="checkbox" x-model="parca.stem"> Kâğıt çubuğun üstünde dursun</label>
                                <label class="dc-anahtar" x-show="secili.tur === 'parcalar'"><input type="checkbox" x-model="parca.fener"> Işık huzmesi yaysın (deniz feneri için)</label>
                                <template x-if="gorsel(parca.g)?.tabela"><div class="sd-iki2"><label>Tabeladaki yazı<input type="text" maxlength="24" x-bind:value="parca.yazi?.tr || ''" x-on:input="parcaYazi('tr', $event.target.value)" x-bind:placeholder="hedefAdi(parca.hedef) || 'Boş'"></label><label>İngilizcesi<input type="text" maxlength="24" x-bind:value="parca.yazi?.en || ''" x-on:input="parcaYazi('en', $event.target.value)"></label></div></template>
                                <label>Tıklanınca nereye gitsin?<select x-bind:value="parca.hedef || ''" x-on:change="hedefSec(parca, $event.target.value)"><option value="">Bir yere gitmesin</option><template x-for="(liste, grup) in ayar.hedefler" x-bind:key="grup"><optgroup x-bind:label="grup"><template x-for="(ad, h) in liste" x-bind:key="h"><option x-bind:value="h" x-text="ad" x-bind:selected="h === parca.hedef"></option></template></optgroup></template></select></label>
                                <label x-show="parca.hedef === 'adres'">Adres<input type="url" placeholder="https://..." x-model="parca.adres"></label>
                            </div></template>

                            <template x-if="!ekliyor && secili?.tur === 'ordek'"><div class="sd-kutu">
                                <div class="sd-bas"><h3>3D ördek</h3><button type="button" class="sd-dugme" x-on:click="secili = null">Listeye dön</button></div>
                                <template x-for="a in ordekAyar" x-bind:key="a.k"><label class="sd-kaydir"><span><span x-text="a.ad"></span><output x-text="goster(sayfa.ordek[a.k])"></output></span><input type="range" x-bind:min="a.min" x-bind:max="a.max" x-bind:step="a.adim" x-model.number="sayfa.ordek[a.k]"></label></template>
                                <label class="dc-anahtar"><input type="checkbox" x-model="sayfa.ordek.yuz"> Suda yüzer gibi salınsın</label>
                            </div></template>

                            <div x-show="!ekliyor && !secili">
                                <button type="button" class="sd-dugme sd-genis" x-on:click="ekliyor = 'parcalar'">+ Parça ekle</button>
                                <div class="sd-satir"><button type="button" x-on:click="secili = { tur: 'ordek' }" x-bind:disabled="!sayfa.ordek.acik"><span class="sd-kucuk"><img src="/gorsel/sahne/ordek.webp" alt=""></span>3D ördek</button><label class="dc-anahtar"><input type="checkbox" x-model="sayfa.ordek.acik"> Görünsün</label></div>
                                <template x-for="[tur, ad] in [['parcalar', 'Kitabın üstünde'], ['cevre', 'Kitabın çevresinde']]" x-bind:key="tur"><div><h4><span x-text="ad"></span> <small x-text="sayfa[tur].length + ' / ' + ayar.enCok.parca"></small></h4>
                                    <ul class="sd-liste"><template x-for="(p, i) in sayfa[tur]" x-bind:key="tur + i"><li><button type="button" x-on:click="secili = { tur, i }"><span class="sd-kucuk"><img x-bind:src="gorsel(p.g)?.u" alt="" loading="lazy"></span><span x-text="gorselAdi(p.g) + (p.hedef ? ', bağlantılı' : '')"></span></button></li></template></ul></div></template>
                            </div>
                        </section>

                        <section x-show="sekme === 'yazi'">
                            <template x-for="[k, ad, en] in [['ad', 'Kısa ad (yandaki düğmede yazar)', 24], ['baslik', 'Büyük başlık', 120], ['metin', 'Altındaki cümle', 240]]" x-bind:key="k"><div><label><span x-text="ad"></span><input type="text" x-bind:maxlength="en" x-model="sayfa[k].tr"></label><label>İngilizcesi<input type="text" x-bind:maxlength="en" x-model="sayfa[k].en" x-bind:placeholder="sayfa[k].tr || ''"></label></div></template>
                            <label>Yandaki düğmenin simgesi<select x-on:change="sayfa.simge = $event.target.value || null"><option value="">Zemine göre kendiliğinden</option><template x-for="(ad, k) in ayar.simgeler" x-bind:key="k"><option x-bind:value="k" x-text="ad" x-bind:selected="k === sayfa.simge"></option></template></select></label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="sayfa.koyu"> Yazılar beyaz olsun (koyu gökyüzü için)</label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="sayfa.yaslar"> Yaş gruplarının ağaçlı kartları dursun</label>
                            <template x-for="(d, i) in sayfa.dugmeler" x-bind:key="i"><fieldset class="sd-kutu"><legend x-text="(i + 1) + '. düğme'"></legend>
                                <div class="sd-iki2"><label>Yazısı<input type="text" maxlength="40" x-model="d.yazi.tr" x-bind:placeholder="hedefAdi(d.hedef, d.adres)"></label><label>İngilizcesi<input type="text" maxlength="40" x-model="d.yazi.en"></label></div>
                                <label>Nereye gitsin?<select x-on:change="hedefSec(d, $event.target.value)"><option value="">Seçin</option><optgroup label="Bu sahnenin sayfası"><template x-for="s in veri.sayfalar" x-bind:key="s.id"><option x-bind:value="'sahne:' + s.id" x-text="s.ad.tr" x-bind:selected="d.hedef === 'sahne:' + s.id"></option></template></optgroup><template x-for="(liste, grup) in ayar.hedefler" x-bind:key="grup"><optgroup x-bind:label="grup"><template x-for="(ad, h) in liste" x-bind:key="h"><option x-bind:value="h" x-text="ad" x-bind:selected="h === d.hedef"></option></template></optgroup></template></select></label>
                                <label x-show="d.hedef === 'adres'">Adres<input type="url" placeholder="https://..." x-model="d.adres"></label>
                                <p class="sd-islem"><label class="dc-anahtar"><input type="checkbox" x-bind:checked="d.stil === 'acik'" x-on:change="d.stil = $event.target.checked ? 'acik' : 'ana'"> Yarı saydam, ikinci düğme</label><button type="button" class="sd-dugme sd-sil" x-on:click="sayfa.dugmeler.splice(i, 1)">Düğmeyi sil</button></p>
                            </fieldset></template>
                            <button type="button" class="sd-dugme" x-show="sayfa.dugmeler.length < 3" x-on:click="sayfa.dugmeler.push({ yazi: { tr: '', en: '' }, hedef: 'sayfa:books.index', stil: 'ana' })">+ Düğme ekle</button>
                        </section>

                        <section x-show="sekme === 'renk'">
                            <h4>Hazır renkler</h4>
                            <ul class="sd-paletler"><template x-for="r in ayar.renkler" x-bind:key="r.ad"><li><button type="button" x-on:click="renkVer(r)"><span x-bind:style="`background:linear-gradient(${r.renk.ust},${r.renk.orta} 40%,${r.renk.alt} 55%,${r.renk.tepe[1]} 56%,${r.renk.halka[2]})`"></span><span x-text="r.ad"></span></button></li></template></ul>
                            <template x-for="[baslik, liste] in renkler" x-bind:key="baslik"><div><h4 x-text="baslik"></h4><div class="sd-renkler"><template x-for="[k, i, ad] in liste" x-bind:key="k + i"><label><input type="color" x-bind:value="i === null ? sayfa.renk[k] : sayfa.renk[k][i]" x-on:input="renkYaz(k, i, $event.target.value)"><span x-text="ad"></span></label></template></div></div></template>
                            <label class="sd-kaydir"><span>Güneşin gücü <output x-text="goster(sayfa.renk.guc)"></output></span><input type="range" min="0.5" max="4" step="0.05" x-model.number="sayfa.renk.guc"></label>
                            <label class="sd-kaydir"><span>Genel aydınlık <output x-text="goster(sayfa.renk.dolgu)"></output></span><input type="range" min="0.5" max="3" step="0.05" x-model.number="sayfa.renk.dolgu"></label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="sayfa.gece"> Gece: ateş böcekleri uçsun</label>
                        </section>

                        <section x-show="sekme === 'genel'">
                            <h4>Bu sayfa</h4>
                            <template x-for="[k, ad, grup, bos] in [['baski', 'Kitabın sayfasındaki zemin', 'Sayfa zeminleri', false], ['dal', 'Önde duran dal', 'Öndeki dallar', true]]" x-bind:key="k"><label><span x-text="ad"></span><select x-on:change="sayfa[k] = $event.target.value || null"><template x-if="bos"><option value="">Olmasın</option></template><template x-for="[g, r] in secenek(grup)" x-bind:key="g"><option x-bind:value="g" x-text="r.ad" x-bind:selected="g === sayfa[k]"></option></template></select></label></template>
                            <p class="sd-islem"><button type="button" class="sd-dugme" x-on:click="tasi(-1)" x-bind:disabled="no === 0">Öne al</button><button type="button" class="sd-dugme" x-on:click="tasi(1)" x-bind:disabled="no === veri.sayfalar.length - 1">Sona al</button><button type="button" class="sd-dugme sd-sil" x-on:click="sayfaSil()" x-bind:disabled="veri.sayfalar.length < 2">Sayfayı sil</button></p>
                            <label class="dc-anahtar"><input type="checkbox" x-model="sayfa.gizli"> Bu sayfayı sitede gizle</label>
                            <h4>Bütün sahne</h4>
                            <label>Kitabın kapağı<select x-on:change="veri.kapak = $event.target.value || null"><option value="">Hazır kapak</option><template x-for="[g, r] in secenek('')" x-bind:key="g"><option x-bind:value="g" x-text="r.ad" x-bind:selected="g === veri.kapak"></option></template></select></label>
                            <label class="sd-dugme sd-yukle">Bilgisayardan görsel yükle<input type="file" class="dc-gizli" accept="image/png,image/webp,image/avif,image/jpeg" x-on:change="resimYukle($event)"></label>
                            <p class="sd-not">Yüklenen görsel yukarıdaki listelere eklenir. Sayfa zemini için 2000×1286 piksel uygundur.</p>
                            <label class="dc-anahtar"><input type="checkbox" x-model="veri.ordek"> 3D ördek olsun</label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="veri.toz"> Havada uçuşan toz ve ışıklar olsun</label>
                            <label class="dc-anahtar"><input type="checkbox" x-model="veri.acik"> Sahne sitede açık</label>
                        </section>
                    </div>
                </div>
            </div>
        </div>

        <x-filament::section heading="Önceki hâller" description="Her kayıt burada durur, en çok 20 tane saklanır.">
            @forelse ($this->versions() as $i => $version)
                <div class="sd-surum" wire:key="surum-{{ $version->id }}"><span><b>{{ $version->created_at->timezone(config('app.timezone'))->translatedFormat('j F Y H:i') }}</b> {{ $version->user_name }}</span>@if ($i === 0)<x-filament::badge color="success">Sitede</x-filament::badge>@else{{ ($this->restoreAction)(['id' => $version->id]) }}@endif</div>
            @empty
                <p class="dc-bos">Sitede siteyle gelen hazır sahne var. İlk kaydınız burada görünecek.</p>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>

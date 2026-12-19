@use('App\Support\PageStore')
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/js/panel-kapak.js'])
    @php($e = $this->edition)
    @if (! $e)
        <x-filament::section>Önce “Bilgiler” bölümünden en az bir baskı ekleyin.</x-filament::section>
    @else
        <div class="dc" wire:key="baski-{{ $e->id }}" x-data="sayfaAraci" data-ayar="{{ json_encode(['oran' => $e->front?->height ? $e->front->width / $e->front->height : ($e->height_mm ? $e->width_mm / $e->height_mm : .75), 'kalan' => PageStore::MAX_PAGES - $e->pages->count(), 'azami' => PageStore::MAX_PAGES, 'en' => $e->width_mm, 'sirt' => $e->thickness_mm]) }}" x-on:beforeunload.window="birak($event)">
            @if ($this->getRecord()->editions()->count() > 1)
                <x-filament::tabs label="Baskılar">
                    @foreach ($this->getRecord()->editions()->get() as $other)
                        <x-filament::tabs.item :active="$other->is($e)" wire:click="$set('editionId', {{ $other->id }})">{{ $other->languageLabel('tr') }}</x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            @endif

            <x-filament::section heading="Kapaklar" description="Matbaaya giden açık kapak dosyası varsa tek seferde üçe kesilir. Elinizde ayrı ayrı görseller varsa “Bilgiler” bölümünden seçin.">
                <x-slot name="afterHeader">
                    <x-filament::button tag="label" icon="heroicon-o-scissors" x-bind:class="mod && 'dc-kapali'">Açık kapak dosyasından kes<input type="file" class="dc-gizli" accept=".pdf,image/png,image/jpeg,image/webp,image/avif" x-on:change="kapakAc($event)"></x-filament::button>
                </x-slot>
                <div class="dc-kapaklar">
                    @foreach (['back' => 'Arka kapak', 'spine' => 'Sırt', 'front' => 'Ön kapak'] as $side => $label)
                        <figure class="dc-{{ $side }}">@if ($e->{$side})<img src="{{ $e->{$side}->url(480) }}" alt="{{ $label }}">@else<span>Yok</span>@endif<figcaption>{{ $label }}</figcaption></figure>
                    @endforeach
                </div>
            </x-filament::section>

            <x-filament::section heading="Sitede çevrilen sayfalar" :description="$e->pages->count().' sayfa ekli. PDF ve görselleri karışık seçebilirsiniz; sürükleyerek sıralayın.'">
                <x-slot name="afterHeader">
                    <x-filament::button tag="label" icon="heroicon-o-arrow-up-tray" x-bind:class="mod && 'dc-kapali'">Sayfa ekle<input type="file" multiple class="dc-gizli" accept=".pdf,image/png,image/jpeg,image/webp,image/avif" x-on:change="sayfaAc($event)"></x-filament::button>
                </x-slot>
                <label class="dc-anahtar"><input type="checkbox" wire:click="togglePreview" @checked($e->preview_enabled)> Ziyaretçiler bu sayfaları sitede çevirebilsin</label>
                @if ($e->pages->isEmpty())
                    <p class="dc-bos">Henüz sayfa yok. Sayfa eklenmeyen kitabın yalnız kapağı 3D görünür.</p>
                @else
                    <ol class="dc-sayfalar" x-sortable x-on:end.stop="$wire.sortPages($event.target.sortable.toArray())">
                        @foreach ($e->pages as $page)
                            <li wire:key="sayfa-{{ $page->id }}" x-sortable-item="{{ $page->id }}">
                                <img x-sortable-handle src="{{ $page->url('kucuk') }}" alt="{{ $loop->iteration }}. sayfa" width="{{ $page->width }}" height="{{ $page->height }}" loading="lazy">
                                <div><b>{{ $loop->iteration }}</b>
                                    <x-filament::icon-button icon="heroicon-m-chevron-left" size="sm" color="gray" label="{{ $loop->iteration }}. sayfayı öne al" wire:click="movePage({{ $page->id }}, -1)" :disabled="$loop->first"/>
                                    <x-filament::icon-button icon="heroicon-m-chevron-right" size="sm" color="gray" label="{{ $loop->iteration }}. sayfayı sona al" wire:click="movePage({{ $page->id }}, 1)" :disabled="$loop->last"/>
                                    {{ ($this->deletePageAction)(['id' => $page->id]) }}</div>
                            </li>
                        @endforeach
                    </ol>
                    <div class="dc-alt">{{ $this->clearPagesAction }}</div>
                @endif
            </x-filament::section>

            <div wire:ignore>
                <dialog class="dc-pencere" x-ref="pencere" x-on:cancel.prevent="kapat()" aria-labelledby="dc-baslik">
                    <header><h2 id="dc-baslik" x-text="mod === 'kapak' ? 'Açık kapağı kes' : 'Eklenecek sayfaları seçin'"></h2><button type="button" x-on:click="kapat()" x-bind:disabled="yukleniyor">Kapat</button></header>
                    <p class="dc-hata" role="alert" x-show="hata" x-text="hata"></p>
                    <p class="dc-durum" role="status" x-show="durum" x-text="durum"></p>

                    <template x-if="mod === 'sayfa'"><section>
                        <div class="dc-araclar">
                            <button type="button" x-on:click="hepsi(true)">Hepsini seç</button><button type="button" x-on:click="hepsi(false)">Seçimi kaldır</button>
                            <label>Kenarlardan kırp <input type="range" min="0" max="12" step="0.5" x-model.number="kirp"> <output x-text="'%' + kirp.toLocaleString('tr')"></output></label>
                            <label x-show="genisVar"><input type="checkbox" x-model="bol"> Yan yana çift sayfaları ikiye böl</label>
                        </div>
                        <ul class="dc-secim"><template x-for="s in sayfalar" x-bind:key="s.no"><li><label x-bind:class="s.sec && 'secili'">
                            <span class="dc-resim" x-bind:class="cift(s) && 'bolunur'" x-bind:style="`aspect-ratio:${s.en}/${s.boy}`"><img x-bind:src="s.kucuk || ''" x-show="s.kucuk" alt=""><i x-bind:style="`inset:${kirp * Math.min(s.en, s.boy) / s.boy}% ${kirp * Math.min(s.en, s.boy) / s.en}%`"></i></span>
                            <span><input type="checkbox" x-model="s.sec"> <span x-text="s.ad"></span></span></label></li></template></ul>
                        <footer><p x-text="ozet"></p><x-filament::button x-on:click="sayfaYukle()" x-bind:disabled="yukleniyor || !adet || adet > ayar.kalan">Seçilenleri ekle</x-filament::button></footer>
                    </section></template>

                    <template x-if="mod === 'kapak' && kapak"><section>
                        <p>Çizgileri sürükleyin: dıştakiler kırpma payını atar, ortadaki iki çizgi sırtın kenarlarına gelmeli. Çizgi seçiliyken ok tuşları ince ayar yapar.</p>
                        <div class="dc-kes" x-ref="kes" x-bind:style="`aspect-ratio:${kapak.en}/${kapak.boy}`">
                            <img x-bind:src="kapak.resim" alt="Açık kapak">
                            <template x-for="c in cizgiler" x-bind:key="c.ad"><button type="button" role="slider" x-bind:class="c.yatay ? 'yatay' : 'dikey'" x-bind:style="(c.yatay ? 'top:' : 'left:') + c.yer * 100 + '%'" x-bind:aria-label="c.etiket" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="Math.round(c.yer * 100)"
                                x-on:pointerdown.prevent="tut(c, $event)" x-on:keydown="it(c, $event)"></button></template>
                            <template x-for="p in parcalar" x-bind:key="p.ad"><span class="dc-parca" x-bind:style="`left:${p.x * 100}%;top:${p.y * 100}%;width:${p.w * 100}%;height:${p.h * 100}%`" x-text="p.etiket"></span></template>
                        </div>
                        <label class="dc-anahtar"><input type="checkbox" x-model="ters"> Ön kapak solda (Arapça gibi sağdan sola okunan kitaplar)</label>
                        <footer><p>Kaydedince eski kapak görselleri silinmez, Görseller bölümünde kalır.</p><x-filament::button x-on:click="kapakYukle()" x-bind:disabled="yukleniyor">Kapakları kaydet</x-filament::button></footer>
                    </section></template>
                </dialog>
            </div>
        </div>
    @endif
</x-filament-panels::page>

@php
    $title = $chosen->title ?: $book->label();
    $tones = $book->tones($chosen);
    $languages = $book->visibleEditions->countBy('language');
    $has3d = $book->visibleEditions->contains(fn ($e) => $e->front_id !== null);
    $person = fn ($p) => '<a href="'.e(lroute('books.index', ['kisi' => $p->slug])).'">'.e($p->name).'</a>';
    $mm = fn ($v) => rtrim(rtrim(number_format($v / 10, 1, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.');
    $texts = collect(['ac', 'kapat', 'onceki', 'sonraki', 'arka', 'on', 'ses_acik', 'ses_kapali', 'buyut', 'kucult', 'ipucu', 'ipucu_ac', 'son', 'son_alt', 'hata'])->mapWithKeys(fn ($k) => [$k => t("onizleme.{$k}")]);
@endphp
<x-site :title="$title" :description="$chosen->description ?: $book->localized('description')" :image="$chosen->front?->url(960)" class="detay" script="resources/js/kitap.js" :index="! $draft"
    :style="App\Support\Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('kitap.taslak') }}</p>@endif
    <div class="oyun">
        <x-kontur/>
        <section class="inceleme" aria-label="{{ t('onizleme.ad') }}">
            <div class="masa">
                <div class="duz" style="--or:{{ $viewer[$chosen->id]['oran'] }}"><x-kapak :edition="$chosen" :title="$title" :width="960" :lazy="false"/></div>
                @if ($has3d)<canvas tabindex="0" role="img" aria-label="{{ str_replace(':ad', $title, t('onizleme.gorunum')) }}"></canvas>@endif
                <p class="ipucu" hidden></p>
            </div>
            {{-- Düğmeler baştan yer tutar; kitap hazır olunca kapak yerinden oynamaz --}}
            <div class="kumanda" @if (! $has3d) hidden @endif>
                <button type="button" class="dugme ac" @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>{{ $texts['ac'] }}</button>
                <span class="cevir" hidden><button type="button" class="yon geri" aria-label="{{ $texts['onceki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button><output class="sayfa" aria-live="polite"></output><button type="button" class="yon ileri" aria-label="{{ $texts['sonraki'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></span>
                <button type="button" class="kucuk arka">{{ $texts['arka'] }}</button>
                <button type="button" class="kucuk kapat" hidden>{{ $texts['kapat'] }}</button>
                <button type="button" class="kucuk ses" aria-pressed="false" @if (! $viewer[$chosen->id]['sayfalar']) hidden @endif>{{ $texts['ses_kapali'] }}</button>
                <button type="button" class="kucuk buyut" aria-pressed="false">{{ $texts['buyut'] }}</button>
            </div>
        </section>
        <section class="kunye">
            <p class="yol"><a href="{{ lroute('books.index') }}">{{ t('menu.books') }}</a>@if ($book->series?->is_published) / <a href="{{ lroute('series.show', $book->series->slug) }}">{{ $book->series->name }}</a>@if ($book->series_no), {{ str_replace(':no', $book->series_no, t('seri.kacinci')) }}@endif @endif</p>
            @if ($book->visibleEditions->count() > 1)
                <nav class="baski" aria-label="{{ t('kitap.baskilar') }}">
                    @foreach ($book->visibleEditions as $e)
                        <a href="{{ lroute('books.show', ['slug' => $book->slug, 'baski' => $e->id]) }}" data-baski="{{ $e->id }}" rel="nofollow" @if ($e->is($chosen)) aria-current="true" @endif>{{ $e->languageLabel() }}@if ($languages[$e->language] > 1 && $e->binding), {{ t("cilt.{$e->binding->value}") }}@endif</a>
                    @endforeach
                </nav>
            @endif
            @foreach ($book->visibleEditions as $e)
                @php
                    $text = $e->description ?: $book->localized('description');
                    $textLang = $e->description ? $e->language : (filled($book->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr');
                    $rows = array_filter([
                        'yas' => $book->ageGroups->map(fn ($a) => '<a href="'.e(lroute('books.index', ['yas' => $a->slug])).'">'.e($a->label()).'</a>')->join(', '),
                        'tur' => $book->genres->map(fn ($g) => '<a href="'.e(lroute('books.index', ['tur' => $g->slug])).'">'.e($g->label()).'</a>')->join(', '),
                        'dil' => e($e->languageLabel()), 'sayfa' => e($e->page_count),
                        'boyut' => $e->width_mm && $e->height_mm ? e($mm($e->width_mm).' × '.$mm($e->height_mm).' cm') : null,
                        'cilt' => $e->binding ? e(t("cilt.{$e->binding->value}")) : null, 'cevirmen' => $e->translators->map($person)->join(', '),
                        'ozgun' => e($e->original_title), 'baski' => e(collect([$e->print_no, $e->print_year])->filter()->join(', ')), 'isbn' => e($e->isbn),
                    ], filled(...));
                @endphp
                <div class="bilgiler" data-bilgi="{{ $e->id }}" data-baslik="{{ $e->title ?: $book->label() }}" @if (! $e->is($chosen)) hidden @endif>
                    <h1 @if ($e->title) lang="{{ $e->language }}" @endif>{{ $e->title ?: $book->label() }}</h1>
                    @if ($book->authors->isNotEmpty() || $book->illustrators->isNotEmpty())
                        <p class="kisi">@if ($book->authors->isNotEmpty())<span>{{ t('kitap.yazan') }} {!! $book->authors->map($person)->join(', ') !!}</span>@endif @if ($book->illustrators->isNotEmpty())<span>{{ t('kitap.cizen') }} {!! $book->illustrators->map($person)->join(', ') !!}</span>@endif</p>
                    @endif
                    @if ($e->price !== null || $e->buyable() || $e->stock === App\Enums\Stock::SoldOut)
                        <div class="alis">
                            <x-fiyat :product="$e"/>
                            <x-satin-al :product="$e"/>
                            @if ($e->price !== null)<p class="dip">{{ t('fiyat.not') }}</p>@endif
                        </div>
                    @endif
                    @if ($text)
                        <div class="tanitim" lang="{{ $textLang }}">@foreach (preg_split('/\R{2,}/', trim($text)) as $part)<p>{!! nl2br(e($part)) !!}</p>@endforeach</div>
                    @endif
                    <dl>@foreach ($rows as $key => $value)<div><dt>{{ t("kunye.{$key}") }}</dt><dd>{!! $value !!}</dd></div>@endforeach</dl>
                </div>
            @endforeach
            @foreach ($book->sets as $set)
                <p class="sette">{{ t('kitap.sette') }} <a href="{{ lroute('sets.show', $set->slug) }}">{{ $set->label() }}</a></p>
            @endforeach
        </section>
    </div>
    @if ($similar->isNotEmpty())
        <section class="benzer">
            <x-kesik :colors="['var(--t1)', 'var(--t0)', '#fff']"/>
            <h2>{{ t('kitap.benzer') }}</h2>
            <ul class="kitaplar izgara">@foreach ($similar as $other)<x-kitap :book="$other"/>@endforeach</ul>
        </section>
    @endif
    @foreach ($book->visibleEditions as $e)
        <div class="altbar" data-bilgi="{{ $e->id }}" @if (! $e->is($chosen)) hidden @endif><x-fiyat :product="$e"/><x-satin-al :product="$e" :short="true"/></div>
    @endforeach
    <script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $chosen->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
</x-site>

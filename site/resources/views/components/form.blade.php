{{-- Panelde hazırlanan form. JavaScript kapalıyken de çalışır: sonuç adresteki ?form=... ile gösterilir --}}
{{-- raf: kitap sorusu büyük kapaklı rafa dönüşür, her kitabın adedi yazılır (toplu alım sayfası, resources/js/toplu.js) --}}
@props(['form', 'heading' => 'h2', 'buttons' => false, 'raf' => false])
@php
    use App\Support\Contact;
    use App\Support\FormFields;
    use App\Support\Icons;
    $state = match (request()->query('form')) { "alindi-{$form->id}" => 'alindi', "hata-{$form->id}" => 'hata', default => null };
    $errors = $state === 'hata' ? (array) session('form_hatalar', []) : [];
    $old = fn (string $name) => $state === 'hata' ? old($name) : null;
    $auto = ['eposta' => 'email', 'telefon' => 'tel'];
    $named = false;
    $privacy = Contact::privacyUrl();
    $types = ['eposta' => 'email', 'telefon' => 'tel', 'tarih' => 'date', 'metin' => 'text', 'sayi' => 'text'];
@endphp
<div {{ $attributes->class('formkart') }} id="form-{{ $form->id }}">
    <div class="tesekkur" role="status" tabindex="-1" @if ($state !== 'alindi') hidden @endif>
        <img src="/gorsel/ordek.webp" alt="" width="520" height="440">
        <p>{{ $form->localized('success') ?: t('form.alindi') }}</p>
        <a class="kucuk" href="{{ url()->current() }}#form-{{ $form->id }}" data-yeni>{{ t('form.yeni') }}</a>
    </div>
    <form method="post" action="{{ lroute('forms.store', $form->id) }}" enctype="multipart/form-data" data-gidiyor="{{ t('form.gidiyor') }}" data-hata="{{ t('form.hata') }}" data-buyuk="{{ str_replace(':mb', FormFields::MAX_MB, t('form.hata_dosya_buyuk')) }}" data-mb="{{ FormFields::MAX_MB }}" @if ($state === 'alindi') hidden @endif>
        @if ($form->localized('title'))<{{ $heading }}>{{ $form->localized('title') }}</{{ $heading }}>@endif
        @if ($form->localized('text'))<p class="formyazi">{!! nl2br(e($form->localized('text'))) !!}</p>@endif
        <div class="alanlar">
            @foreach ($form->fields ?? [] as $f)
                @php
                    $name = "f_{$f['id']}"; $id = "{$name}-{$form->id}"; $label = FormFields::text($f['label']); $help = FormFields::text($f['help'] ?? null);
                    $need = $f['required'] ?? false; $error = $errors[$name] ?? null; $was = $old($name); $type = $f['type'];
                    if ($type === 'dosya') { $help = trim($help.' '.str_replace(':mb', FormFields::MAX_MB, t('form.dosya_not'))); }
                    $says = trim(($help ? "{$id}-n " : '')."{$id}-h");
                    $common = 'id="'.$id.'" name="'.$name.'" aria-describedby="'.$says.'"'.($need ? ' required' : '').($error ? ' aria-invalid="true"' : '');
                    $fill = $auto[$type] ?? ($type === 'metin' && ! $named ? 'name' : null);
                    $named = $named || $type === 'metin';
                    $options = array_map(fn ($o) => FormFields::text($o), $f['options'] ?? []);
                @endphp
                <div @class(['alan', 'yarim' => $f['half'] ?? false, "tur-{$type}"])>
                    @if ($type === 'kutu')
                        <label class="onay"><input type="checkbox" value="1" {!! $common !!} @checked($was)><span>{{ $label }}</span></label>
                    @elseif ($buttons && $type === 'secim' && count($options) <= FormFields::MAX_BUTTONS)
                        <fieldset aria-describedby="{{ $says }}" @if ($error) aria-invalid="true" @endif>
                            <legend>{{ $label }}@if (! $need) <i>({{ t('form.zorunlu') }})</i>@endif</legend>
                            <div class="konular">
                                @foreach ($options as $i => $option)
                                    <label class="konu"><input type="radio" name="{{ $name }}" value="{{ $i }}" @required($need) @checked((string) $was === (string) $i && $was !== null)>{!! Icons::svg(isset(FormFields::ICONS[$f['options'][$i]['ikon'] ?? '']) ? $f['options'][$i]['ikon'] : 'sohbet') !!}<span>{{ $option }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>
                    @elseif (in_array($type, ['coklu', 'kitap'], true))
                        <fieldset aria-describedby="{{ $says }}" @if ($error) aria-invalid="true" @endif>
                            <legend>{{ $label }}@if (! $need) <i>({{ t('form.zorunlu') }})</i>@endif</legend>
                            @if ($type === 'coklu')
                                <div class="secenekler">@foreach ($options as $i => $option)<label class="onay"><input type="checkbox" name="{{ $name }}[]" value="{{ $i }}" @checked(in_array((string) $i, (array) $was, true))><span>{{ $option }}</span></label>@endforeach</div>
                            @elseif ($raf)
                                @php($counts = (array) $old("n_{$f['id']}"))
                                <div class="kitapraf" data-raf data-daha="{{ t('toplu.daha') }}">
                                    <div class="rafust jsli">
                                        <input type="search" placeholder="{{ t('form.kitap_ara') }}" aria-label="{{ t('form.kitap_ara') }}" autocomplete="off" data-ara>
                                        <div class="rafher" role="group" aria-label="{{ t('toplu.her') }}"><span>{{ t('toplu.her') }}</span><x-adet data-her value="25" :label="t('toplu.her')"/><button type="button" class="rafuygula" data-uygula hidden>{{ t('toplu.uygula') }}</button></div>
                                    </div>
                                    <ul>
                                        @foreach (FormFields::books() as $book)
                                            @php($count = $counts[$book->id] ?? '')
                                            <li data-kitap="{{ $book->id }}" data-ad="{{ $book->label() }}" style="--ton:{{ $book->tones()[3] }}">
                                                <label><input type="checkbox" name="{{ $name }}[]" value="{{ $book->id }}" @checked(in_array((string) $book->id, (array) $was, true))><span class="rkapak"><x-kapak :edition="$book->edition()" :title="$book->label()"/></span><span class="rad">{{ $book->label() }}</span><span class="rekle" aria-hidden="true">{{ t('toplu.ekle') }}</span></label>
                                                <x-adet class="radet" name="n_{{ $f['id'] }}[{{ $book->id }}]" value="{{ is_scalar($count) ? $count : '' }}" :label="str_replace(':ad', $book->label(), t('toplu.adet'))"/>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="kitapyok" hidden>{{ t('form.kitap_yok') }}</p>
                                    <button type="button" class="rafdaha" data-daha-ac hidden></button>
                                </div>
                            @else
                                <div class="kitapsec" data-secilen="{{ t('form.kitap_secilen') }}">
                                    <input type="search" class="jsli" placeholder="{{ t('form.kitap_ara') }}" aria-label="{{ t('form.kitap_ara') }}" autocomplete="off" data-kitap-ara>
                                    <ul tabindex="0" aria-label="{{ $label }}">
                                        @foreach (FormFields::books() as $book)
                                            @php($front = $book->edition()?->front)
                                            <li><label><input type="checkbox" name="{{ $name }}[]" value="{{ $book->id }}" @checked(in_array((string) $book->id, (array) $was, true))>@if ($front)<img src="{{ $front->url(480) }}" alt="" width="{{ $front->width }}" height="{{ $front->height }}" loading="lazy">@else<b style="background:{{ $book->tones()[2] }}"></b>@endif<span>{{ $book->label() }}</span></label></li>
                                        @endforeach
                                    </ul>
                                    <p class="kitapsay" role="status" hidden></p><p class="kitapyok" hidden>{{ t('form.kitap_yok') }}</p>
                                </div>
                            @endif
                        </fieldset>
                    @else
                        <label for="{{ $id }}">{{ $label }}@if (! $need) <i>({{ t('form.zorunlu') }})</i>@endif</label>
                        @if ($type === 'uzun')
                            <textarea rows="6" maxlength="5000" {!! $common !!}>{{ $was }}</textarea>
                        @elseif ($type === 'secim')
                            <select {!! $common !!}><option value="">{{ t('form.secin') }}</option>@foreach ($options as $i => $option)<option value="{{ $i }}" @selected((string) $was === (string) $i && $was !== null)>{{ $option }}</option>@endforeach</select>
                        @elseif ($type === 'dosya')
                            <input type="file" accept=".pdf,.docx,.jpg,.jpeg" {!! $common !!}>
                        @else
                            <input type="{{ $types[$type] }}" value="{{ $was }}" {!! $common !!} @if ($type === 'metin') maxlength="200" @endif @if ($type === 'sayi') inputmode="numeric" maxlength="7" @endif @if ($fill) autocomplete="{{ $fill }}" @endif>
                        @endif
                    @endif
                    @if ($help)<small id="{{ $id }}-n">{{ $help }}</small>@endif
                    <small class="hatali" id="{{ $id }}-h" data-hata-icin="{{ $name }}" @if (! $error) hidden @endif>{{ $error }}</small>
                </div>
            @endforeach
        </div>
        <p class="tuzak" aria-hidden="true"><label for="site-{{ $form->id }}">Site</label><input id="site-{{ $form->id }}" name="site" tabindex="-1" autocomplete="off"></p>
        <input type="hidden" name="sayfa" value="{{ request()->getPathInfo() }}">
        <div class="alan">
            <label class="onay"><input type="checkbox" name="yetiskin" value="1" required aria-describedby="yetiskin-{{ $form->id }}-h" @checked($old('yetiskin')) @if (isset($errors['yetiskin'])) aria-invalid="true" @endif><span>{{ t('form.yetiskin') }}@if ($privacy) <a href="{{ $privacy }}" target="_blank" rel="noopener">{{ t('form.aydinlatma') }}</a>@endif</span></label>
            <small class="hatali" id="yetiskin-{{ $form->id }}-h" data-hata-icin="yetiskin" @if (! isset($errors['yetiskin'])) hidden @endif>{{ $errors['yetiskin'] ?? '' }}</small>
        </div>
        <p class="cevap" role="status" @if ($state === 'hata') data-hatali @else hidden @endif>@if ($state === 'hata'){{ session('form_hata', t('form.hata')) }}@endif</p>
        <button class="dugme">{{ $form->localized('button') ?: t('form.gonder') }}</button>
    </form>
</div>

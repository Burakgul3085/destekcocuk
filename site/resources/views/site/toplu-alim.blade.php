@php
    use App\Support\Contact;
    use App\Support\FormFields;
    use App\Support\Settings;
    $title = Settings::text('bulk.title') ?: t('menu.bulk');
    $info = Contact::info();
    $steps = collect(Settings::get('bulk.steps'))->map(fn ($s) => ['baslik' => FormFields::text($s['baslik'] ?? null), 'metin' => FormFields::text($s['metin'] ?? null)])->filter(fn ($s) => $s['baslik'] !== '')->values();
    $art = [['yigin', 640, 524], ['kus', 300, 220], ['kamyon', 900, 492], ['balon', 480, 744], ['ordek', 520, 375]];
    $reach = $info['telefonlar'] || $info['epostalar'] || $info['whatsapp'];
@endphp
<x-site :title="$title" :description="Settings::text('bulk.text')" class="topluksayfa">
    <section class="toplu" style="--r:#FFB99D;--ru:var(--murekkep)">
        <div class="topluyazi">
            <h1>{{ $title }}</h1>
            @if (Settings::text('bulk.text'))<p class="bolumyazi">{!! nl2br(e(Settings::text('bulk.text'))) !!}</p>@endif
            <p class="dugmeler"><a class="dugme koyu" href="#form-{{ $form->id }}">{{ $form->localized('title') ?: t('menu.bulk') }}</a></p>
        </div>
        <x-yolda/>
    </section>
    @if ($blocks->isNotEmpty())<div class="toplumetin"><x-govde :blocks="$blocks"/></div>@endif
    <section @class(['teklif', 'yansiz' => $steps->isEmpty() && ! $reach])>
        @if ($blocks->isEmpty())<x-kesikler/>@endif
        @if ($steps->isNotEmpty() || $reach)
            <div class="teklifyan">
                @if ($steps->isNotEmpty())
                    <h2>{{ t('toplu.nasil') }}</h2>
                    <ol class="adimlar">
                        @foreach ($steps as $i => $step)
                            @php [$img, $w, $h] = $art[$i % count($art)]; @endphp
                            <li style="--i:{{ $i }}"><span class="adimno" aria-hidden="true">{{ $i + 1 }}</span><div><h3>{{ $step['baslik'] }}</h3>@if ($step['metin'])<p>{{ $step['metin'] }}</p>@endif</div><img src="/gorsel/sahne/{{ $img }}.webp" alt="" width="{{ $w }}" height="{{ $h }}" loading="lazy"></li>
                        @endforeach
                    </ol>
                @endif
                @if ($reach)
                    <div class="sorukart"><h2>{{ t('toplu.soru') }}</h2><x-iletisim-bilgi :info="$info" :short="true"/></div>
                @endif
            </div>
        @endif
        <x-form :form="$form"/>
    </section>
</x-site>

@php
    use App\Support\Contact;
    use App\Support\Settings;
    $title = Settings::text('bulk.title') ?: t('menu.bulk');
    $info = Contact::info();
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
    <section class="teklif">
        @if ($blocks->isEmpty())<x-kesikler/>@endif
        <div class="teklifyan"><img src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524" loading="lazy"><x-iletisim-bilgi :info="$info" :short="true"/></div>
        <x-form :form="$form"/>
    </section>
</x-site>

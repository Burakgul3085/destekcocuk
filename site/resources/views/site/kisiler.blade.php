<x-site :title="t('menu.people')" :description="t('kisi.aciklama')" class="evsayfa">
    <section class="kisiler bolum" style="--r:#1D2B5C;--ru:#fff">
        <img class="susay" src="/gorsel/ay.webp" alt="" width="520" height="520">
        <h1>{{ t('menu.people') }}</h1>
        @if ($people->isNotEmpty())<x-apartman :people="$people"/>@endif
    </section>
</x-site>

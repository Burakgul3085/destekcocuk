<x-site :title="t('hata.404.baslik')" :index="false">
    <x-golet gece>
        <h1>{{ t('hata.404.baslik') }}</h1>
        <p>{{ t('hata.404.metin') }}</p>
        <a class="dugme" href="{{ locale_url() }}">{{ t('genel.anasayfa') }}</a>
    </x-golet>
</x-site>

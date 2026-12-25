<x-site :title="t('hata.404.baslik')" :index="false" :scene="true">
    <x-golet gece>
        <h1 data-kayip>{{ t('hata.404.baslik') }}</h1>
        <p>{{ t('hata.404.metin') }}</p>
        <a class="dugme" href="{{ lroute('home') }}">{{ t('genel.anasayfa') }}</a>
    </x-golet>
</x-site>

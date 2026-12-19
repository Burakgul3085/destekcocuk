<x-site :title="null" path="">
    <x-golet>
        <p class="slogan">{{ App\Support\Settings::text('site.slogan') }}</p>
        <h1>{{ t('yakinda.baslik') }}</h1>
        <p>{{ t('yakinda.metin') }}</p>
    </x-golet>
</x-site>

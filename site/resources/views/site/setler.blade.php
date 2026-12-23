<x-site :title="t('menu.sets')" :description="t('set.aciklama')" class="setsayfa" script="resources/js/setler.js">
    <section class="kitapci">
        <header class="kitapcibas">
            <h1>{{ t('menu.sets') }}</h1>
            <p>{{ t($sets->isEmpty() ? 'set.bos' : 'set.giris') }}</p>
        </header>
        @if ($sets->isNotEmpty())<x-vitrin :sets="$sets"/>@endif
    </section>
</x-site>

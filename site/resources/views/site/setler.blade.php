<x-site :title="t('menu.sets')" :description="t('set.aciklama')" class="setsayfa">
    <section class="setler">
        <h1>{{ t('menu.sets') }}</h1>
        <ul>
            @forelse ($sets as $set)
                <x-set-karti :set="$set"/>
            @empty
                <li>{{ t('set.bos') }}</li>
            @endforelse
        </ul>
    </section>
</x-site>

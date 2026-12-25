@php
    use Filament\Support\Icons\Heroicon;
    use function Filament\Support\generate_icon_html;
    $groups = $this->groups();
@endphp
<x-filament-panels::page>
    @vite(['resources/css/panel.css', 'resources/css/rapor.css'])
    <div class="dc rp yg">
        <label class="yg-ara">
            {{ generate_icon_html(Heroicon::MagnifyingGlass) }}
            <span class="rp-gizli">Yapmak istediğiniz iş</span>
            <input type="search" wire:model.live.debounce.300ms="q" maxlength="100" placeholder="Örnek: telefonu değiştir, fiyat, logo" autocomplete="off">
        </label>
        <div aria-live="polite">
            @forelse ($groups as $name => $tasks)
                <section class="yg-grup" wire:key="{{ $name }}">
                    <h2>{{ $name }}</h2>
                    <ul>
                        @foreach ($tasks as $task)
                            <li wire:key="{{ $name.$loop->index.$task['baslik'] }}">
                                <a href="{{ $task['url'] }}">
                                    <i aria-hidden="true">{{ generate_icon_html($task['simge']) }}</i>
                                    <span><b>{{ $task['baslik'] }}</b>@if ($task['nasil'])<small>{{ $task['nasil'] }}</small>@endif<em>{{ $task['yer'] }}</em></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <p class="yg-yok">Buna uyan bir iş bulunamadı. Daha kısa yazın, örneğin yalnız “kapak” ya da “adres”.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>

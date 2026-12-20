<div class="dc-aralik">
    @foreach ($this::presets() as $days => $label)
        <x-filament::button size="sm" :color="$report->days() === $days && $report->to->isToday() ? 'primary' : 'gray'" wire:click="preset({{ $days }})">{{ $label }}</x-filament::button>
    @endforeach
    <label>Başlangıç <input type="date" wire:model.live.debounce.600ms="from" max="{{ today()->toDateString() }}"></label>
    <label>Bitiş <input type="date" wire:model.live.debounce.600ms="to" max="{{ today()->toDateString() }}"></label>
</div>

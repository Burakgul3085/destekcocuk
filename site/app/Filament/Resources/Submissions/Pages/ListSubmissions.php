<?php

namespace App\Filament\Resources\Submissions\Pages;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\FormSubmission;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListSubmissions extends ListRecords
{
    protected static string $resource = SubmissionResource::class;

    public function getTabs(): array
    {
        $tab = fn (SubmissionStatus $s) => Tab::make($s->getLabel())->badge(fn () => FormSubmission::where('status', $s)->count() ?: null)->badgeColor($s->getColor())->modifyQueryUsing(fn ($query) => $query->where('status', $s));

        return [
            'gelen' => Tab::make('Gelen')->modifyQueryUsing(fn ($query) => $query->where('status', '!=', SubmissionStatus::Spam)),
            'yeni' => $tab(SubmissionStatus::Fresh), 'okundu' => $tab(SubmissionStatus::Read), 'cevaplandi' => $tab(SubmissionStatus::Answered), 'istenmeyen' => $tab(SubmissionStatus::Spam), 'hepsi' => Tab::make('Hepsi'),
        ];
    }

    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);
        $this->dispatch('refresh-sidebar');
    }
}

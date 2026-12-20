<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Enums\NewsletterStatus;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Support\Mailing;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;

class EditNewsletter extends EditRecord
{
    protected static string $resource = NewsletterResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activityTitle();
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([...NewsletterResource::previewActions(), NewsletterResource::copyAction(), NewsletterResource::deleteAction()]),
            NewsletterResource::testAction(), ...NewsletterResource::pauseActions(), NewsletterResource::sendAction(),
        ];
    }

    /** Gönderilen bülten değiştirilemez; üyelere giden neyse burada o görünür */
    protected function getFormActions(): array
    {
        return $this->getRecord()->editable() ? parent::getFormActions() : [];
    }

    protected function beforeSave(): void
    {
        abort_unless($this->getRecord()->fresh()->editable(), 403);
    }

    public function content(Schema $schema): Schema
    {
        $n = fn () => $this->getRecord();

        return $schema->components([
            Callout::make(fn () => $n()->refresh()->status->getLabel().': '.NewsletterResource::progress($n()))->visible(fn () => ! $n()->editable())
                ->description(fn () => $n()->problem ?: match ($n()->status) {
                    NewsletterStatus::Sending => 'Sırada '.Mailing::counts($n())['sirada'].' üye var. Saatlik sınıra göre azar azar gönderilir.',
                    NewsletterStatus::Paused => 'Sürdürünce kaldığı yerden devam eder, kimseye iki kez gitmez.',
                    default => 'Değiştirmek için kopyasını çıkarın.',
                })
                ->status(fn () => $n()->problem ? 'danger' : ($n()->status === NewsletterStatus::Sent ? 'success' : 'info'))->poll(fn () => $n()->status === NewsletterStatus::Sending ? '10s' : null),
            ...parent::content($schema)->getComponents(withHidden: true),
        ]);
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Kaydet');
    }
}

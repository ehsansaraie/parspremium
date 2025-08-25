<?php

namespace App\Filament\Resources\EmailTemplateResource\Pages;

use App\Filament\Resources\EmailTemplateResource;
use App\Models\EmailTemplate;
use Filament\Resources\Pages\EditRecord;

class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    public function mount($record = null): void
    {
        $this->record = EmailTemplate::first();
        $this->fillForm();
    }

    protected function fillForm(): void
    {
        $this->form->fill(
            $this->record->toArray()
        );
    }
}

<?php

namespace App\Filament\Resources\PreMadeAccountResource\Pages;

use App\Filament\Resources\PreMadeAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPreMadeAccount extends EditRecord
{
    protected static string $resource = PreMadeAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

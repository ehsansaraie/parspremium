<?php

namespace App\Filament\Resources\PreMadeAccountResource\Pages;

use App\Filament\Resources\PreMadeAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPreMadeAccounts extends ListRecords
{
    protected static string $resource = PreMadeAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

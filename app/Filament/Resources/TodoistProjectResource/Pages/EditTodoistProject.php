<?php

namespace App\Filament\Resources\TodoistProjectResource\Pages;

use App\Filament\Resources\TodoistProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTodoistProject extends EditRecord
{
    protected static string $resource = TodoistProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

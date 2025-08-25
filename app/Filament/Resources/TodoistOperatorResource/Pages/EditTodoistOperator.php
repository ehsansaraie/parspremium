<?php

namespace App\Filament\Resources\TodoistOperatorResource\Pages;

use App\Filament\Resources\TodoistOperatorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTodoistOperator extends EditRecord
{
    protected static string $resource = TodoistOperatorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

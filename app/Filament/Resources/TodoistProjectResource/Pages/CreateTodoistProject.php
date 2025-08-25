<?php

namespace App\Filament\Resources\TodoistProjectResource\Pages;

use App\Filament\Resources\TodoistProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateTodoistProject extends CreateRecord
{
    protected static string $resource = TodoistProjectResource::class;
}

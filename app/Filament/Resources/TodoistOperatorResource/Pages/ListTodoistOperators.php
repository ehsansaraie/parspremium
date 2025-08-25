<?php

namespace App\Filament\Resources\TodoistOperatorResource\Pages;

use App\Filament\Resources\TodoistOperatorResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Notifications\Notification;

class ListTodoistOperators extends ListRecords
{
    protected static string $resource = TodoistOperatorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sync_todoist')
                ->label('Sync from Todoist')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    \Artisan::call('todoist:sync-operators');
                    Notification::make()
                        ->title('Sync Started')
                        ->body('Operators sync has been initiated. Check the logs for progress.')
                        ->success()
                        ->send();
                }),
        ];
    }
}

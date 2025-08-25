<?php

namespace App\Filament\Resources\TodoistProjectResource\Pages;

use App\Filament\Resources\TodoistProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ListTodoistProjects extends ListRecords
{
    protected static string $resource = TodoistProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - projects are synced from Todoist
            Action::make('sync_todoist')
                ->label('Sync from Todoist')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    \Artisan::call('todoist:sync-projects');
                    Notification::make()
                        ->title('Sync Started')
                        ->body('Projects sync has been initiated. Check the logs for progress.')
                        ->success()
                        ->send();
                }),
        ];
    }
}

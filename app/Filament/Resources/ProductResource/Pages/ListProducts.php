<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Jobs\SyncSazitoProducts;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Notifications\Notification;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sync_sazito')
                ->label('Sync from Sazito')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    SyncSazitoProducts::dispatch();
                    Notification::make()
                        ->title('Sync Started')
                        ->body('Products sync has been dispatched to background. Check the logs for progress.')
                        ->success()
                        ->send();
                }),
        ];
    }
}

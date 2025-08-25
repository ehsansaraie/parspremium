<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Jobs\SyncSazitoOrders;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_sazito')
                ->label('Sync from Sazito')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    SyncSazitoOrders::dispatch();
                    Notification::make()
                        ->title('Sync Started')
                        ->body('Orders sync has been dispatched to background. Check the logs for progress.')
                        ->success()
                        ->send();
                }),
        ];
    }
}

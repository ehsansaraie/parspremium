<?php

namespace App\Filament\Resources\ProductVariantResource\Pages;

use App\Filament\Resources\ProductVariantResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Notifications\Notification;

class ListProductVariants extends ListRecords
{
    protected static string $resource = ProductVariantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sync_sazito')
                ->label('Sync from Sazito')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    \Artisan::call('sazito:sync-products');
                    Notification::make()
                        ->title('Sync Started')
                        ->body('Product variants sync has been initiated. Check the logs for progress.')
                        ->success()
                        ->send();
                }),
        ];
    }
}

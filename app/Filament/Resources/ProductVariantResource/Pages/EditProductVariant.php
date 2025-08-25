<?php

namespace App\Filament\Resources\ProductVariantResource\Pages;

use App\Filament\Resources\ProductVariantResource;
use Filament\Pages\Actions\ButtonAction;
use Filament\Resources\Pages\EditRecord;

class EditProductVariant extends EditRecord
{
    protected static string $resource = ProductVariantResource::class;

    public function getTitle(): string
    {
        return 'View Product Variant';
    }

    protected function getHeaderActions(): array
    {
        return [
        ];
    }

    protected function getFormActions(): array
    {
        return [
            ButtonAction::make('save')
                ->label('Save')
                ->action('save'),
            ButtonAction::make('cancel')
                ->label('Cancel')
                ->action('cancel'),
        ];
    }
}

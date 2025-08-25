<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class InvoiceItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'invoiceItems';

    protected static ?string $title = 'Invoice Items';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_name')->label('Product')->searchable(),
                TextColumn::make('variant_name')->label('Variant')->searchable(),
                TextColumn::make('sku')->label('SKU')->searchable()->copyable(),
                TextColumn::make('quantity')->label('Qty')->numeric()->sortable(),
                TextColumn::make('unit_price')->label('Unit Price')->money('USD')->sortable(),
                TextColumn::make('total_price')->label('Total')->money('USD')->sortable(),
                TextColumn::make('discount_amount')->label('Discount')->money('USD')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_percentage')->label('Discount %')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('variant_attributes')
                    ->label('Variant Attributes')
                    ->formatStateUsing(fn($state) => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : null)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable(),
                TextColumn::make('form_attributes')
                    ->label('Form Inputs')
                    ->formatStateUsing(fn($state) => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : null)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable(),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([])
            ->defaultSort('id', 'asc');
    }
}



<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PreMadeAccountResource\Pages;
use App\Models\PreMadeAccount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PreMadeAccountResource extends Resource
{
    protected static ?string $model = PreMadeAccount::class;
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationIcon = 'heroicon-o-key';


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('product_variant_id')
                    ->relationship('productVariant', 'sku')
                    ->required()
                    ->searchable()
                    ->label('Product Variant'),
                Forms\Components\TextInput::make('username')
                    ->required()
                    ->maxLength(255)
                    ->label('Username'),
                Forms\Components\TextInput::make('password')
                    ->required()
                    ->maxLength(255)
                    ->label('Password'),
                Forms\Components\RichEditor::make('description')
                    ->required()
                    ->columnSpan('full'),
                Forms\Components\TextInput::make('max_usage_count')
                    ->required()
                    ->numeric()
                    ->default(1)
                    ->label('Max Usage Count'),
                Forms\Components\TextInput::make('current_usage_count')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->label('Current Usage Count'),
                Forms\Components\DatePicker::make('expires_at')
                    ->label('Expires At'),
                Forms\Components\Toggle::make('is_available')
                    ->required()
                    ->default(true)
                    ->label('Available'),
                Forms\Components\DateTimePicker::make('last_used_at')
                    ->disabled()
                    ->label('Last Used At'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('productVariant.sku')
                    ->searchable()
                    ->sortable()
                    ->label('Product SKU'),
                Tables\Columns\TextColumn::make('productVariant.product.name')
                    ->searchable()
                    ->sortable()
                    ->label('Product'),
                Tables\Columns\TextColumn::make('username')
                    ->searchable()
                    ->label('Username'),
                Tables\Columns\TextColumn::make('current_usage_count')
                    ->numeric()
                    ->sortable()
                    ->label('Used'),
                Tables\Columns\TextColumn::make('max_usage_count')
                    ->numeric()
                    ->sortable()
                    ->label('Max'),
                Tables\Columns\IconColumn::make('is_available')
                    ->boolean()
                    ->label('Available'),
                Tables\Columns\TextColumn::make('expires_at')
                    ->date()
                    ->sortable()
                    ->label('Expires'),
                Tables\Columns\TextColumn::make('last_used_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Last Used'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('Available'),
                Tables\Filters\SelectFilter::make('product_variant_id')
                    ->relationship('productVariant', 'sku')
                    ->label('Product Variant'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPreMadeAccounts::route('/'),
            'create' => Pages\CreatePreMadeAccount::route('/create'),
            'edit' => Pages\EditPreMadeAccount::route('/{record}/edit'),
        ];
    }
}

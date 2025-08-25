<?php

namespace App\Filament\Resources\ProductVariantResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
// BadgeColumn removed - using TextColumn with badge() instead
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\SelectFilter;

class PreMadeAccountsRelationManager extends RelationManager
{
    protected static string $relationship = 'preMadeAccounts';

    protected static ?string $recordTitleAttribute = 'username';

    protected static ?string $title = 'Pre-made Accounts';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('username')
                    ->label('Username')
                    ->required()
                    ->maxLength(255),

                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->required()
                    ->maxLength(255),

                Forms\Components\RichEditor::make('description')
                    ->label('Description / Usage Instructions')
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('current_usage_count')
                    ->label('Current Usage Count')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->helperText('Number of times this account has been used'),

                TextInput::make('max_usage_count')
                    ->label('Max Usage Count')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->helperText('Maximum number of times this account can be used'),

                DateTimePicker::make('expires_at')
                    ->label('Expires At')
                    ->nullable()
                    ->helperText('When this account expires'),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                DateTimePicker::make('last_used_at')
                    ->label('Last Used At')
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')
                    ->label('Username')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('password')
                    ->label('Password')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->formatStateUsing(fn($state) => '••••••••'),

                TextColumn::make('current_usage_count')
                    ->label('Usage')
                    ->sortable(),

                TextColumn::make('max_usage_count')
                    ->label('Max Usage')
                    ->sortable(),



                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime()
                    ->sortable(),

                BooleanColumn::make('is_active')
                    ->label('Active')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('reset_usage')
                    ->label('Reset Usage')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update(['current_usage_count' => 0]);
                    })
                    ->visible(fn($record) => $record->current_usage_count > 0),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

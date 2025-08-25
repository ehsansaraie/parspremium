<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TodoistOperatorResource\Pages;
use App\Filament\Resources\TodoistOperatorResource\RelationManagers;
use App\Models\TodoistOperator;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;

class TodoistOperatorResource extends Resource
{
    protected static ?string $model = TodoistOperator::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';


    protected static ?string $modelLabel = 'Todoist Operator';

    protected static ?string $pluralModelLabel = 'Todoist Operators';




    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('todoist_id')
                    ->label('Todoist ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                BooleanColumn::make('is_active')
                    ->label('Active')
                    ->sortable(),

                BadgeColumn::make('current_task_count')
                    ->label('Tasks')
                    ->color(fn(string $state): string => match (true) {
                        $state == 0 => 'success',
                        $state <= 3 => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('last_assigned_at')
                    ->label('Last Assigned')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('assigned_products_count')
                    ->label('Assigned Variants')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->defaultSort('name', 'asc');
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\TodoistOperatorResource\RelationManagers\AssignedProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTodoistOperators::route('/'),
            'view' => Pages\ViewTodoistOperator::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('assignedProducts as assigned_products_count');
    }
}

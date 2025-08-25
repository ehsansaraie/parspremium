<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TodoistProjectResource\Pages;
use App\Models\TodoistProject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;

class TodoistProjectResource extends Resource
{
    protected static ?string $model = TodoistProject::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    // Hide projects from navigation entirely (read-only via sync)
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationGroup = 'Todoist Management';

    protected static ?string $modelLabel = 'Todoist Project';

    protected static ?string $pluralModelLabel = 'Todoist Projects';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Project Information')
                    ->schema([
                        TextInput::make('todoist_id')
                            ->label('Todoist ID')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('name')
                            ->label('Project Name')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Section::make('Status & Configuration')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),

                        Select::make('priority')
                            ->label('Priority')
                            ->options([
                                1 => 'Low (1)',
                                2 => 'Medium (2)',
                                3 => 'High (3)',
                                4 => 'Critical (4)',
                                5 => 'Emergency (5)',
                            ])
                            ->default(1)
                            ->required(),

                        TextInput::make('current_task_count')
                            ->label('Current Task Count')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(1000)
                            ->helperText('Maximum 300 tasks recommended per project'),

                        DateTimePicker::make('last_task_created_at')
                            ->label('Last Task Created At')
                            ->nullable(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('todoist_id')
                    ->label('Todoist ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Project Name')
                    ->searchable()
                    ->sortable(),

                BooleanColumn::make('is_active')
                    ->label('Active')
                    ->sortable(),

                BadgeColumn::make('priority')
                    ->label('Priority')
                    ->color(fn(string $state): string => match (true) {
                        $state >= 4 => 'danger',
                        $state >= 3 => 'warning',
                        default => 'success',
                    }),

                BadgeColumn::make('current_task_count')
                    ->label('Tasks')
                    ->color(fn(string $state): string => match (true) {
                        $state == 0 => 'success',
                        $state <= 100 => 'info',
                        $state <= 200 => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('last_task_created_at')
                    ->label('Last Task')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active Status'),

                SelectFilter::make('priority')
                    ->label('Priority')
                    ->options([
                        1 => 'Low (1)',
                        2 => 'Medium (2)',
                        3 => 'High (3)',
                        4 => 'Critical (4)',
                        5 => 'Emergency (5)',
                    ]),

                Filter::make('available_projects')
                    ->label('Available Projects (< 300 tasks)')
                    ->query(fn(Builder $query): Builder => $query->where('current_task_count', '<', 300)),

                Filter::make('full_projects')
                    ->label('Full Projects (≥ 300 tasks)')
                    ->query(fn(Builder $query): Builder => $query->where('current_task_count', '>=', 300)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('reset_task_count')
                    ->label('Reset Task Count')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (TodoistProject $record) {
                        $record->update([
                            'current_task_count' => 0,
                            'last_task_created_at' => null,
                        ]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->action(function ($records) {
                            $records->each(function ($record) {
                                $record->update(['is_active' => true]);
                            });
                        }),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate Selected')
                        ->icon('heroicon-o-x-circle')
                        ->action(function ($records) {
                            $records->each(function ($record) {
                                $record->update(['is_active' => false]);
                            });
                        }),
                ]),
            ])
            ->defaultSort('priority', 'desc');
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
            'index' => Pages\ListTodoistProjects::route('/'),
            'create' => Pages\CreateTodoistProject::route('/create'),
            'edit' => Pages\EditTodoistProject::route('/{record}/edit'),
            'view' => Pages\ViewTodoistProject::route('/{record}'),
        ];
    }
}

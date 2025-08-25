<?php

namespace App\Filament\Resources\TodoistOperatorResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\TernaryFilter;

class AssignedProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignedProducts';

    protected static ?string $recordTitleAttribute = 'sku';

    protected static ?string $title = 'Assigned Products';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('product_variant_id')
                    ->label('Product Variant')
                    ->relationship('productVariant', 'name')
                    ->searchable()
                    ->required(),

                Toggle::make('is_active')
                    ->label('Active Assignment')
                    ->default(true),

                TextInput::make('priority')
                    ->label('Priority')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->maxValue(10)
                    ->helperText('Higher number means higher priority'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sku')
                    ->label('Variant SKU')
                    ->searchable()
                    ->sortable(),


                BooleanColumn::make('is_active')
                    ->label('Active')
                    ->sortable(),

                BadgeColumn::make('priority')
                    ->label('Priority')
                    ->color(fn(string $state): string => match (true) {
                        $state >= 8 => 'danger',
                        $state >= 5 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('created_at')
                    ->label('Assigned At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('assign_product')
                    ->label('Assign Product (all variants)')
                    ->icon('heroicon-o-plus')
                    ->form([
                        Select::make('product_id')
                            ->label('Product')
                            ->searchable()
                            ->preload()
                            ->getSearchResultsUsing(function (string $query) {
                                return \App\Models\Product::query()
                                    ->where('name', 'like', "%{$query}%")
                                    ->limit(50)
                                    ->pluck('name', 'id');
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $p = \App\Models\Product::find($value);
                                return $p ? ($p->name) : '';
                            })
                            ->required(),
                        Toggle::make('is_active')->label('Active Assignment')->default(true),
                        TextInput::make('priority')->label('Priority')->numeric()->default(1)->minValue(1)->maxValue(10),
                    ])
                    ->action(function (array $data): void {
                        /** @var \App\Models\TodoistOperator $operator */
                        $operator = $this->getOwnerRecord();
                        $productId = (int) $data['product_id'];
                        $variants = \App\Models\ProductVariant::where('product_id', $productId)->pluck('id');

                        foreach ($variants as $variantId) {
                            $operator->assignedProducts()->syncWithoutDetaching([
                                $variantId => [
                                    'is_active' => (bool) ($data['is_active'] ?? true),
                                    'priority' => (int) ($data['priority'] ?? 1),
                                ],
                            ]);
                        }
                    }),

                Tables\Actions\Action::make('assign_product_variant')
                    ->label('Assign Single Variant')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Select::make('product_variant_id')
                            ->label('Product Variant')
                            ->searchable()
                            ->preload()
                            ->getSearchResultsUsing(function (string $query) {
                                return \App\Models\ProductVariant::query()
                                    ->with('product')
                                    ->where('sku', 'like', "%{$query}%")
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn($v) => [
                                        $v->id => $v->sku . ' — ' . ($v->product->name ?? ''),
                                    ]);
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $v = \App\Models\ProductVariant::with('product')->find($value);
                                return $v ? ($v->sku . ' — ' . ($v->product->name ?? '')) : '';
                            })
                            ->required(),
                        Toggle::make('is_active')->label('Active Assignment')->default(true),
                        TextInput::make('priority')->label('Priority')->numeric()->default(1)->minValue(1)->maxValue(10),
                    ])
                    ->action(function (array $data): void {
                        /** @var \App\Models\TodoistOperator $operator */
                        $operator = $this->getOwnerRecord();
                        $variantId = (int) $data['product_variant_id'];
                        $operator->assignedProducts()->syncWithoutDetaching([
                            $variantId => [
                                'is_active' => (bool) ($data['is_active'] ?? true),
                                'priority' => (int) ($data['priority'] ?? 1),
                            ],
                        ]);
                    }),

                Tables\Actions\Action::make('remove_product_assignments')
                    ->label('Remove Product Assignments')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->form([
                        Select::make('product_id')
                            ->label('Product')
                            ->searchable()
                            ->preload()
                            ->getSearchResultsUsing(function (string $query) {
                                return \App\Models\Product::query()
                                    ->where('name', 'like', "%{$query}%")
                                    ->limit(50)
                                    ->pluck('name', 'id');
                            })
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var \App\Models\TodoistOperator $operator */
                        $operator = $this->getOwnerRecord();
                        $productId = (int) $data['product_id'];
                        $variantIds = \App\Models\ProductVariant::where('product_id', $productId)->pluck('id')->all();
                        if (!empty($variantIds)) {
                            $operator->assignedProducts()->detach($variantIds);
                        }
                    }),

                Tables\Actions\Action::make('remove_single_variant')
                    ->label('Remove Single Variant')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->form([
                        Select::make('product_variant_id')
                            ->label('Product Variant')
                            ->searchable()
                            ->preload()
                            ->getSearchResultsUsing(function (string $query) {
                                return \App\Models\ProductVariant::query()
                                    ->with('product')
                                    ->where('sku', 'like', "%{$query}%")
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn($v) => [
                                        $v->id => $v->sku . ' — ' . ($v->product->name ?? ''),
                                    ]);
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $v = \App\Models\ProductVariant::with('product')->find($value);
                                return $v ? ($v->sku . ' — ' . ($v->product->name ?? '')) : '';
                            })
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var \App\Models\TodoistOperator $operator */
                        $operator = $this->getOwnerRecord();
                        $variantId = (int) $data['product_variant_id'];
                        $operator->assignedProducts()->detach([$variantId]);
                    }),
            ])
            ->actions([
                Tables\Actions\DetachAction::make(),
                Tables\Actions\Action::make('delete_assignment')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $operator = $this->getOwnerRecord();
                        $operator->assignedProducts()->detach([$record->id]);
                    }),
                Tables\Actions\Action::make('edit_assignment')
                    ->label('Edit Assignment')
                    ->icon('heroicon-o-pencil-square')
                    ->form([
                        Toggle::make('is_active')->label('Active Assignment')->default(true),
                        TextInput::make('priority')->label('Priority')->numeric()->default(1)->minValue(1)->maxValue(10),
                    ])
                    ->action(function ($record, array $data) {
                        $record->pivot->update([
                            'is_active' => (bool) ($data['is_active'] ?? true),
                            'priority' => (int) ($data['priority'] ?? 1),
                        ]);
                    })
            ])
            ->defaultSort('priority', 'desc');
    }
}

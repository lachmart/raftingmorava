<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use App\Models\SiteSetting;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('programs'))
            ->reorderable('sort')
            ->afterReordering(fn () => SiteSetting::bumpContentVersion())
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Název')
                    ->state(fn (Category $record) => $record->translated('name')),
                TextColumn::make('slug')->label('Adresa')
                    ->state(fn (Category $record) => '/'.$record->translated('slug').'/'),
                TextColumn::make('programs_count')->label('Programů'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

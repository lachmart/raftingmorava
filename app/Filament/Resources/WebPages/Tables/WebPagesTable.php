<?php

namespace App\Filament\Resources\WebPages\Tables;

use App\Models\WebPage;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Název')
                    ->state(fn (WebPage $record) => $record->translated('title')),
                TextColumn::make('slug')->label('Adresa')
                    ->state(fn (WebPage $record) => '/'.$record->translated('slug').'/'),
                IconColumn::make('published')->label('Na webu')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

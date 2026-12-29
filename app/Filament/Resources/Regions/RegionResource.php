<?php

namespace App\Filament\Resources\Regions;

use App\Filament\Resources\Regions\Pages\ManageRegions;
use App\Filament\Web\WebFields;
use App\Models\Region;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $modelLabel = 'oblast';

    protected static ?string $pluralModelLabel = 'oblasti';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...WebFields::translatedName(),
            TextInput::make('slug')->label('Adresa ve filtru (slug)')->required()->maxLength(255)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->afterReordering(fn () => SiteSetting::bumpContentVersion())
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Název')->state(fn (Region $record) => $record->translated('name')),
                TextColumn::make('slug')->label('Slug'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRegions::route('/')];
    }
}

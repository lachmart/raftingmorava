<?php

namespace App\Filament\Resources\Vessels;

use App\Filament\Resources\Vessels\Pages\ManageVessels;
use App\Filament\Web\WebFields;
use App\Models\Vessel;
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

class VesselResource extends Resource
{
    protected static ?string $model = Vessel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $modelLabel = 'plavidlo';

    protected static ?string $pluralModelLabel = 'plavidla';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 3;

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
                TextColumn::make('name')->label('Název')->state(fn (Vessel $record) => $record->translated('name')),
                TextColumn::make('slug')->label('Slug'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVessels::route('/')];
    }
}

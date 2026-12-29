<?php

namespace App\Filament\Resources\Partners;

use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Web\WebFields;
use App\Models\Partner;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $modelLabel = 'partner';

    protected static ?string $pluralModelLabel = 'partneři';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Název')->required()->maxLength(255),
            TextInput::make('url')->label('Odkaz')->url()->maxLength(255),
            WebFields::image('logo', 'partners', 'Logo'),
            Toggle::make('published')->label('Zobrazit na webu')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->afterReordering(fn () => SiteSetting::bumpContentVersion())
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Název'),
                TextColumn::make('url')->label('Odkaz'),
                IconColumn::make('published')->label('Na webu')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartners::route('/')];
    }
}

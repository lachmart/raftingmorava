<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\TeamMembers\Pages\ManageTeamMembers;
use App\Filament\Web\WebFields;
use App\Models\SiteSetting;
use App\Models\TeamMember;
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

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'člen týmu';

    protected static ?string $pluralModelLabel = 'tým';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Jméno')->required()->maxLength(255),
            TextInput::make('role.cs')->label('Role (CZ)'),
            TextInput::make('role.en')->label('Role (EN)'),
            TextInput::make('phone')->label('Telefon')->tel()->helperText('Vyplněný telefon se zobrazí na webu.'),
            TextInput::make('email')->label('E-mail')->email()->helperText('Vyplněný e-mail se zobrazí na webu.'),
            WebFields::image('photo', 'team'),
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
                TextColumn::make('name')->label('Jméno'),
                TextColumn::make('role')->label('Role')->state(fn (TeamMember $record) => $record->translated('role')),
                IconColumn::make('published')->label('Na webu')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTeamMembers::route('/')];
    }
}

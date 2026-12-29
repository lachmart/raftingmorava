<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Filament\Web\WebFields;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EquipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Název')->required()->maxLength(255),
                TextInput::make('price_per_day')->label('Cena za den / kus (Kč)')->numeric()->minValue(0)
                    ->helperText('Prázdné = vybavení se neúčtuje zvlášť (jen na akcích s instruktorem).'),
                Toggle::make('active')->label('Aktivní')->default(true)->inline(false),
                Textarea::make('note')->label('Poznámka')->columnSpanFull()->rows(2),
                Section::make('Web – půjčovna')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('public')->label('Zobrazit v ceníku půjčovny')->inline(false),
                        TextInput::make('web_order')->label('Pořadí')->numeric()->default(0),
                        TextInput::make('public_name.cs')->label('Název na webu (CZ)')
                            ->required(fn (Get $get) => (bool) $get('public'))
                            ->helperText('Prázdné u neveřejného vybavení.'),
                        TextInput::make('public_name.en')->label('Název na webu (EN)'),
                        Textarea::make('description.cs')->label('Popis (CZ)')->rows(2),
                        Textarea::make('description.en')->label('Popis (EN)')->rows(2),
                        WebFields::image('cover', 'equipment'),
                    ]),
            ]);
    }
}

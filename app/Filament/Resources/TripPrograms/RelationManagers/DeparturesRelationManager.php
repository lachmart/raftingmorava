<?php

namespace App\Filament\Resources\TripPrograms\RelationManagers;

use App\Models\ProgramDeparture;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

// Dates offered on the website. Status and visibility can be switched right in the table.
class DeparturesRelationManager extends RelationManager
{
    protected static string $relationship = 'departures';

    protected static ?string $title = 'Termíny na webu';

    protected static ?string $modelLabel = 'termín';

    protected static ?string $pluralModelLabel = 'termíny';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('start_date')->label('Od')->required()->native(false)->displayFormat('d.m.Y')
                ->live()
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                    // Pre-fill the end from the program's length.
                    if (filled($state) && blank($get('end_date'))) {
                        $days = max(1, (int) $this->getOwnerRecord()->number_of_days);
                        $set('end_date', Carbon::parse($state)->addDays($days - 1)->toDateString());
                    }
                }),
            DatePicker::make('end_date')->label('Do')->required()->native(false)->displayFormat('d.m.Y')
                ->afterOrEqual('start_date'),
            Select::make('status')->label('Obsazenost')->options(ProgramDeparture::STATUSES)->required(),
            Toggle::make('provisional')->label('Předběžný termín')->inline(false),
            Toggle::make('published')->label('Zobrazit na webu')->default(true)->inline(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Nabídka termínů pro web. Uplynulé termíny z webu zmizí samy, tady zůstávají pod filtrem Minulé.')
            ->defaultSort('start_date')
            ->columns([
                TextColumn::make('start_date')->label('Termín')->sortable()
                    ->formatStateUsing(fn (ProgramDeparture $record) => $record->label()),
                SelectColumn::make('status')->label('Obsazenost')
                    ->options(ProgramDeparture::STATUSES)->selectablePlaceholder(false)
                    ->rules(['required', 'in:'.implode(',', array_keys(ProgramDeparture::STATUSES))]),
                IconColumn::make('provisional')->label('Předběžný')->boolean(),
                ToggleColumn::make('published')->label('Na webu'),
            ])
            ->filters([
                SelectFilter::make('period')->label('Období')
                    ->options(['current' => 'Aktuální', 'past' => 'Minulé'])
                    ->default('current')
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'current' => $query->whereDate('end_date', '>=', ProgramDeparture::today()),
                        'past' => $query->past(),
                        default => $query,
                    }),
            ])
            ->headerActions([CreateAction::make()->label('Přidat termín')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}

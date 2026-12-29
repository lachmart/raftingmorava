<?php

namespace App\Filament\Resources\TripPrograms\Schemas;

use App\Filament\Web\WebFields;
use App\Models\Category;
use App\Models\Location;
use App\Models\Region;
use App\Models\TripProgram;
use App\Models\Vessel;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TripProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Program')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Ceník')->schema([
                            Section::make()
                                ->columns(2)
                                ->schema([
                                    TextInput::make('name')->label('Název')
                                        ->required()->columnSpanFull(),
                                    Select::make('web_category_id')->label('Kategorie')
                                        ->options(fn () => Category::options()),
                                    Toggle::make('active')->label('Aktivní')->default(true)->inline(false),
                                    TextInput::make('price_per_person')->label('Cena za osobu (Kč)')
                                        ->numeric(),
                                    TextInput::make('instructor_reward')->label('Odměna instruktora (Kč)')
                                        ->required()
                                        ->numeric()
                                        ->default(0.0),
                                    TextInput::make('number_of_days')->label('Počet dní')
                                        ->numeric()->minValue(1)->default(1)->required()
                                        ->helperText('Délka výletu ve dnech – podle toho se určí termín do.'),
                                    TextInput::make('duration_minutes')->label('Délka trvání (min)')
                                        ->numeric()->minValue(0)
                                        ->helperText('Konec výletu se předvyplní jako start plus tento počet minut. Prázdné = nevyplní se.'),
                                    TextInput::make('meeting_offset_minutes')->label('Sraz před startem (min)')
                                        ->numeric()->minValue(0)->default(50)->required()
                                        ->helperText('Sraz výletu se předvyplní jako start minus tento počet minut.'),
                                    Textarea::make('description')->label('Popis')
                                        ->columnSpanFull(),
                                ]),

                            // Day-by-day boarding-point template. Order = trip day order; when an inquiry is converted
                            // to a trip, each day gets the boarding point for its order and the number of rows sets the
                            // trip length. Even a single-day program should have one row = the start boarding point.
                            Section::make('Úseky po dnech')
                                ->description('Ke každému dnu výletu přiřaď nástupní místo, odkud se ten den vyráží, a případně výstupní místo, kde úsek končí. Počet řádků zároveň určuje délku výletu a při převodu poptávky se místa přiřadí dnům podle pořadí.')
                                ->schema([
                                    Repeater::make('programDays')
                                        ->hiddenLabel()
                                        ->relationship()
                                        ->orderColumn('order')
                                        ->reorderable()
                                        ->itemLabel(fn (array $state): ?string => collect([$state['location_id'] ?? null, $state['end_location_id'] ?? null])
                                            ->filter()->map(fn ($id) => Location::find($id)?->name)->filter()->implode(' → ') ?: null)
                                        ->columns(2)
                                        ->schema([
                                            Select::make('location_id')->label('Nástupní místo')
                                                ->relationship('location', 'name', fn ($query) => $query->where('active', true))
                                                ->searchable()->preload()->required()->live()
                                                ->createOptionForm([TextInput::make('name')->label('Název místa')->required()]),
                                            Select::make('end_location_id')->label('Výstupní místo')
                                                ->relationship('endLocation', 'name', fn ($query) => $query->where('active', true))
                                                ->searchable()->preload()->live()
                                                ->createOptionForm([TextInput::make('name')->label('Název místa')->required()]),
                                        ])
                                        ->addActionLabel('Přidat den')
                                        ->defaultItems(0),
                                ]),
                        ]),
                        Tab::make('Web')->schema(self::webSchema()),
                    ]),
            ]);
    }

    /** Website fields. Texts are required only once the program is published. */
    private static function webSchema(): array
    {
        $published = fn (Get $get) => (bool) $get('published');

        return [
            Section::make('Zařazení na webu')
                ->columns(3)
                ->schema([
                    Toggle::make('published')->label('Publikovat na webu')->live()->inline(false)
                        ->helperText('Obecné paušály a interní programy nechej nepublikované.'),
                    Select::make('region_id')->label('Oblast')->options(fn () => Region::options()),
                    Select::make('vessels')->label('Plavidla')->multiple()
                        ->relationship('vessels', 'slug')
                        ->getOptionLabelFromRecordUsing(fn (Vessel $record) => $record->translated('name'))
                        ->preload(),
                    Select::make('difficulty')->label('Obtížnost')->options(TripProgram::DIFFICULTIES),
                    Select::make('price_unit')->label('Cena je')->options(TripProgram::PRICE_UNITS)
                        ->default('person')->required()->selectablePlaceholder(false)
                        ->helperText('Prázdná cena v ceníku = na webu „cena na dotaz“.'),
                    Select::make('schedule_mode')->label('Termíny na webu')->options(TripProgram::SCHEDULE_MODES)
                        ->default('on_request')->required()->selectablePlaceholder(false)
                        ->helperText('Termíny se vypisují pod formulářem v tabulce „Termíny na webu“.'),
                    TextInput::make('min_age')->label('Věk od')->numeric()->minValue(0),
                    TextInput::make('web_order')->label('Pořadí v kategorii')->numeric()->default(0),
                    TextInput::make('group_min')->label('Skupina od (osob)')->numeric()->minValue(1),
                    TextInput::make('group_max')->label('Skupina do (osob)')->numeric()->minValue(1),
                ]),

            WebFields::translatedTabs(fn (string $lang) => [
                ...collect(WebFields::titleWithSlug(TripProgram::class, $lang, requiredCs: false))
                    ->map(fn ($field) => $lang === 'cs' ? $field->required($published) : $field)
                    ->all(),
                Textarea::make("perex.{$lang}")->label('Perex (text na kartu)')->rows(2)->maxLength(300),
                WebFields::richText('description_web', $lang, 'Popis'),
                WebFields::richText('included', $lang, 'V ceně'),
                WebFields::richText('bring', $lang, 'Co s sebou'),
                TextInput::make("camp.{$lang}")->label('Kemp / ubytování')->maxLength(255),
                TextInput::make("departure_place.{$lang}")->label('Odjezd (místo)')->maxLength(255)->placeholder('např. Olomouc'),
                Textarea::make("price_note.{$lang}")->label('Rozpad ceny')->rows(2)
                    ->placeholder('např. 290 Kč rafting + 330 Kč lanové centrum'),
                TextInput::make("duration_label.{$lang}")->label('Délka (text)')
                    ->placeholder('např. 2,5 + 3 h')
                    ->helperText('Prázdné = spočítá se z délky trvání / počtu dní.'),
                ...WebFields::seo($lang),
            ]),

            Section::make('Harmonogram')
                ->schema([
                    Repeater::make('itinerary')->hiddenLabel()
                        ->schema([
                            TextInput::make('day')->label('Den')->numeric()->minValue(1)->placeholder('1')
                                ->helperText('Jen u vícedenních výletů.'),
                            TextInput::make('time')->label('Čas')->placeholder('9:00'),
                            Textarea::make('text.cs')->label('Text (CZ)')->rows(2)->required(),
                            Textarea::make('text.en')->label('Text (EN)')->rows(2),
                        ])
                        ->columns(4)->reorderable()->defaultItems(0)
                        ->addActionLabel('Přidat bod harmonogramu'),
                ]),

            Section::make('Fotky')
                ->schema([
                    WebFields::image('cover', 'programs', 'Úvodní fotka'),
                    WebFields::gallery('programs'),
                ]),
        ];
    }
}

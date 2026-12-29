<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?string $modelLabel = 'recenze';

    protected static ?string $pluralModelLabel = 'recenze';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('author')->label('Autor')->required()->maxLength(255),
            Textarea::make('text.cs')->label('Text (CZ)')->rows(4)->required(),
            Textarea::make('text.en')->label('Text (EN)')->rows(4),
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
                TextColumn::make('author')->label('Autor'),
                TextColumn::make('text')->label('Text')->limit(60)->state(fn (Testimonial $record) => $record->translated('text')),
                IconColumn::make('published')->label('Na webu')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTestimonials::route('/')];
    }
}

<?php

namespace App\Filament\Web;

use App\Rules\UniqueTranslatedSlug;
use App\Support\Web\ImageOptimizer;
use Closure;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

// Shared form pieces for website content. Translated fields bind to "<field>.<lang>"
// inside JSON columns cast to array.
final class WebFields
{
    public const LANGS = ['cs' => 'Čeština', 'en' => 'Angličtina'];

    /** CS / EN tabs; $fields(string $lang) returns the components of one language. */
    public static function translatedTabs(Closure $fields): Tabs
    {
        return Tabs::make('Překlady')
            ->tabs(collect(self::LANGS)->map(fn (string $label, string $lang) => Tab::make($label)->schema($fields($lang)))->values()->all())
            ->columnSpanFull();
    }

    /** Title + slug; the slug is pre-filled from the title while it's still empty. */
    public static function titleWithSlug(string $modelClass, string $lang, string $field = 'title', string $label = 'Název', bool $requiredCs = true): array
    {
        return [
            TextInput::make("{$field}.{$lang}")->label($label)
                ->required($lang === 'cs' && $requiredCs)->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($lang) {
                    if (blank($get("slug.{$lang}")) && filled($state)) {
                        $set("slug.{$lang}", Str::slug($state));
                    }
                }),
            TextInput::make("slug.{$lang}")->label('Adresa (slug)')
                ->required($lang === 'cs' && $requiredCs)->maxLength(255)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->rules(fn (?Model $record) => [new UniqueTranslatedSlug($modelClass, $lang, $record)])
                ->helperText($lang === 'en' ? 'Prázdné = použije se česká adresa.' : 'Malá písmena, číslice a pomlčky. Měl by odpovídat dnešnímu webu.'),
        ];
    }

    public static function seo(string $lang): array
    {
        return [
            TextInput::make("seo_title.{$lang}")->label('SEO titulek')->maxLength(70)
                ->helperText('Prázdné = použije se název.'),
            Textarea::make("seo_description.{$lang}")->label('SEO popis')->rows(2)->maxLength(170),
        ];
    }

    public static function richText(string $field, string $lang, string $label): RichEditor
    {
        return RichEditor::make("{$field}.{$lang}")->label($label)
            // Only what the API contract promises (no attachments – photos have their own fields).
            ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
            ->columnSpanFull();
    }

    /** Short translated name (CS + EN side by side) for small catalogs. */
    public static function translatedName(string $field = 'name', string $label = 'Název'): array
    {
        return [
            TextInput::make("{$field}.cs")->label($label.' (CZ)')->required()->maxLength(255),
            TextInput::make("{$field}.en")->label($label.' (EN)')->maxLength(255),
        ];
    }

    /** One image stored as {path, width, height, alt{cs,en}}; shrunk in the browser, compressed on the server. */
    public static function image(string $field, string $directory, string $label = 'Fotka'): Group
    {
        return Group::make([
            self::upload("{$field}.path", $directory)->label($label)->columnSpanFull(),
            TextInput::make("{$field}.alt.cs")->label('Popisek fotky (CZ)'),
            TextInput::make("{$field}.alt.en")->label('Popisek fotky (EN)'),
        ])->columns(2)->columnSpanFull();
    }

    public static function gallery(string $directory): Repeater
    {
        return Repeater::make('gallery')->label('Galerie')
            ->schema([
                self::upload('path', $directory)->label('Fotka')->required()->columnSpanFull(),
                TextInput::make('alt.cs')->label('Popisek (CZ)'),
                TextInput::make('alt.en')->label('Popisek (EN)'),
            ])
            ->columns(2)->grid(2)
            ->reorderable()->collapsible()
            ->defaultItems(0)
            ->addActionLabel('Přidat fotku')
            ->columnSpanFull();
    }

    private static function upload(string $statePath, string $directory): FileUpload
    {
        return FileUpload::make($statePath)
            ->disk('uploads')->directory($directory)->visibility('public')
            ->image()
            ->imageResizeMode('contain')
            ->imageResizeTargetWidth('1920')
            ->imageResizeTargetHeight('1920')
            ->imageResizeUpscale(false)
            // Checked in the browser against the original; only the shrunk photo is sent.
            ->maxSize(30720)
            ->helperText('Nahraj klidně originál z foťáku nebo mobilu (do 30 MB), systém ho sám zmenší a zkomprimuje.')
            ->saveUploadedFileUsing(self::storeOptimized(...));
    }

    private static function storeOptimized(BaseFileUpload $component, TemporaryUploadedFile $file): ?string
    {
        $optimized = $file->exists() ? ImageOptimizer::optimize($file->getRealPath()) : null;
        if ($optimized === null) {
            return $component->saveUploadedFile($file);
        }

        $name = pathinfo($component->getUploadedFileNameForStorage($file), PATHINFO_FILENAME);
        $path = trim($component->getDirectory()."/{$name}.{$optimized['extension']}", '/');

        // Fall back to the original when the disk refuses the write.
        return $component->getDisk()->put($path, $optimized['contents'], 'public')
            ? $path
            : $component->saveUploadedFile($file);
    }
}
